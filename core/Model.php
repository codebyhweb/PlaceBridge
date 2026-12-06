<?php

namespace core;

abstract class Model
{
    public const RULE_REQUIRED = 'required';
    public const RULE_EMAIL = 'email';
    public const RULE_MIN = 'min';
    public const RULE_MAX = 'max';
    public const RULE_MATCH = 'match';
    public const RULE_UNIQUE = 'unique';

    public array $errors = [];

    abstract public function rules(): array;

    public function loadData($data)
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $this->coerceForProperty($key, $value);
            }
        }
    }

    /**
     * Coerce an incoming raw value so it is safe to assign to a typed property.
     * Empty strings become null for int/float but '' for string properties,
     * which keeps typed declarations from throwing TypeErrors.
     */
    private function coerceForProperty(string $property, $value)
    {
        $rp = new \ReflectionProperty($this, $property);
        $type = $rp->getType();
        if (!$type instanceof \ReflectionNamedType) {
            return $value;
        }

        $typeName = $type->getName();
        $nullable = $type->allowsNull();

        if ($value === null) {
            return $nullable ? null : ($typeName === 'string' ? '' : $value);
        }

        switch ($typeName) {
            case 'string':
                return is_array($value) ? implode(',', $value) : (string)$value;
            case 'int':
                if ($value === '') {
                    return $nullable ? null : 0;
                }
                return (int)$value;
            case 'float':
                if ($value === '') {
                    return $nullable ? null : 0.0;
                }
                return (float)$value;
            case 'bool':
                return (bool)$value;
        }

        return $value;
    }

    public function validate()
    {
        foreach ($this->rules() as $attribute => $rules) {
            $value = $this->{$attribute};
            foreach ($rules as $rule) {
                $ruleName = $rule;
                if (!is_string($ruleName)) {
                    $ruleName = $rule[0];
                }
                if ($ruleName === self::RULE_REQUIRED && !$value) {
                    $this->addErrorForRule($attribute, self::RULE_REQUIRED);
                }
                if ($ruleName === self::RULE_EMAIL && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addErrorForRule($attribute, self::RULE_EMAIL);
                }
                if ($ruleName === self::RULE_MIN && strlen($value) < $rule['min']) {
                    $this->addErrorForRule($attribute, self::RULE_MIN, $rule);
                }
                if ($ruleName === self::RULE_MAX && strlen($value) > $rule['max']) {
                    $this->addErrorForRule($attribute, self::RULE_MAX, $rule);
                }
                if ($ruleName === self::RULE_MATCH && $value !== $this->{$rule['match']}) {
                    $rule['match'] = $this->getLabel($rule['match']);
                    $this->addErrorForRule($attribute, self::RULE_MATCH, $rule);
                }
                if ($ruleName === self::RULE_UNIQUE) {
                    $className = $rule['class'];
                    $uniqueAttr = $rule['attribute'] ?? $attribute;
                    $tableName = $className::tableName();
                    
                    $conditions = ["$uniqueAttr = :attr"];
                    $params = [':attr' => $value];


                    // Exclude current record if it exists
                    if ($this instanceof DbModel) {
                        $primaryKey = $this->primaryKey();
                        if (!empty($this->{$primaryKey})) {
                            $conditions[] = "$primaryKey != :pk";
                            $params[':pk'] = $this->{$primaryKey};
                        }
                    }

                    $sql = "SELECT * FROM $tableName WHERE " . implode(" AND ", $conditions);
                    $statement = Application::$app->db->prepare($sql);
                    
                    foreach ($params as $param => $val) {
                        $statement->bindValue($param, $val);
                    }
                    
                    $statement->execute();
                    $record = $statement->fetch();
                    if ($record) {
                        $this->addErrorForRule($attribute, self::RULE_UNIQUE, ['field' => $this->getLabel($attribute)]);
                    }
                }
            }
        }

        return empty($this->errors);
    }

    private function addErrorForRule(string $attribute, string $rule, $params = [])
    {
        $message = $this->errorMessages()[$rule] ?? '';
        foreach ($params as $key => $value) {
            $message = str_replace("{{$key}}", $value, $message);
        }
        $this->errors[$attribute][] = $message;
    }

    public function addError(string $attribute, string $message)
    {
        $this->errors[$attribute][] = $message;
    }

    public function errorMessages()
    {
        return [
            self::RULE_REQUIRED => 'This field is required',
            self::RULE_EMAIL => 'This field must be valid email address',
            self::RULE_MIN => 'Min length of this field must be {min}',
            self::RULE_MAX => 'Max length of this field must be {max}',
            self::RULE_MATCH => 'This field must be the same as {match}',
            self::RULE_UNIQUE => 'Record with this {field} already exists',
        ];
    }

    public function hasError($attribute)
    {
        return $this->errors[$attribute] ?? false;
    }

    public function getFirstError($attribute)
    {
        return $this->errors[$attribute][0] ?? false;
    }

    public function getLabel($attribute)
    {
        return $this->labels()[$attribute] ?? $attribute;
    }

    public function labels(): array
    {
        return [];
    }
}
