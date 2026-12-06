<?php

namespace app\controllers;

use core\Controller;

class HomeController extends Controller
{
    public function index()
    {
        $this->layout = 'landing';
        return $this->render('home', []);
    }
}
