<?php

namespace app\controllers;

use app\models\Department;
use app\models\User;
use core\AuthGuard;
use core\Controller;
use core\Request;
use core\ValidationException;

class AuthController extends Controller
{
    public function setLayout($layout)
    {
        $this->layout = $layout;
    }

    /* ------------------------------------------------ student portal */

    public function showLogin()
    {
        if (AuthGuard::check()) {
            redirect('/portal');
        }
        $this->layout = 'auth';
        return $this->render('auth/login', [
            'title' => 'Student sign in',
            'heading' => 'Welcome back',
            'subheading' => 'Sign in with your email or matriculation number.',
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->getBody();
        $identity = trim((string) ($data['identity'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $errors = [];
        if ($identity === '') {
            $errors['identity'][] = 'Enter your email or matriculation number.';
        }
        if ($password === '') {
            $errors['password'][] = 'Enter your password.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        if (!AuthGuard::attempt($identity, $password)) {
            throw new ValidationException(['identity' => ['Those credentials do not match our records.']]);
        }

        $student = AuthGuard::user();

        // First login: send the student straight to the biodata form.
        if ($student && $student->needsBiodata()) {
            session()->setFlash('success', 'Welcome! Please confirm your details to continue.');
            redirect('/portal/biodata');
        }

        session()->setFlash('success', 'Welcome back.');
        // The attachment request letter is the first task of the programme.
        redirect('/portal/letters');
    }

    public function logout()
    {
        AuthGuard::logout();
        session()->setFlash('success', 'You have been signed out.');
        redirect('/login');
    }

    /* ---------------------------------------------- management portal */

    public function showManageSignin()
    {
        if (AuthGuard::adminCheck()) {
            redirect('/manage');
        }
        $this->layout = 'auth';
        return $this->render('auth/manage-signin', [
            'title' => 'Management sign in',
            'heading' => 'Management sign in',
            'subheading' => 'Authorised staff only.',
        ]);
    }

    public function manageSignin(Request $request)
    {
        $data = $request->getBody();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        if (!AuthGuard::attemptAdmin($email, $password)) {
            throw new ValidationException(['email' => ['Invalid credentials or inactive account.']]);
        }

        session()->setFlash('success', 'Signed in to the management console.');
        redirect('/manage');
    }

    public function manageLogout()
    {
        AuthGuard::logoutAdmin();
        session()->setFlash('success', 'Signed out of the management console.');
        redirect('/manage/signin');
    }

    /* ---------------------------------------------------- passwords */

    public function showForgot()
    {
        $this->layout = 'auth';
        return $this->render('auth/forgot-password', [
            'title' => 'Reset password',
            'heading' => 'Reset your password',
            'subheading' => 'We will email you a link to choose a new password.',
        ]);
    }

    public function forgot(Request $request)
    {
        $email = strtolower(trim((string) ($request->getBody()['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException(['email' => ['Enter a valid email address.']]);
        }

        $user = User::findOne(['email' => $email]);
        if ($user) {
            $token = bin2hex(random_bytes(24));
            $user->save();
            session()->set('password_reset_' . $user->id, $token);
        }

        // Always respond the same way so accounts cannot be enumerated.
        session()->setFlash('success', 'If that address exists, a reset link is on its way.');
        redirect('/login');
    }
}
