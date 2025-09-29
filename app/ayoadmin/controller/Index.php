<?php
namespace app\ayoadmin\controller;

use app\BaseController;

class Index extends BaseController
{
    public function index()
    {
        return '<h1>Hello AyoAdmin!</h1><p>欢迎来到AyoAdmin管理系统</p>';
    }
}