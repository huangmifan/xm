<?php

namespace app\api\validate;

use think\Validate;

class UserValidate extends Validate
{
    protected $rule = [
        'username' => 'require|alphaDash|length:3,20|unique:users',
        'password' => 'require|length:6,20',
        'phone' => 'mobile|unique:users',
        'email' => 'email|unique:users',
        'real_name' => 'require|chs|length:2,10',
        'id_card' => 'require|idCard',
        'account' => 'require',
        'old_password' => 'require',
        'new_password' => 'require|length:6,20',
        'invitation_code' => 'alphaNum|length:8'
    ];

    protected $message = [
        'username.require' => '用户名不能为空',
        'username.alphaDash' => '用户名只能包含字母、数字、下划线和破折号',
        'username.length' => '用户名长度必须在3-20个字符之间',
        'username.unique' => '用户名已存在',
        'password.require' => '密码不能为空',
        'password.length' => '密码长度必须在6-20个字符之间',
        'phone.mobile' => '手机号格式不正确',
        'phone.unique' => '手机号已存在',
        'email.email' => '邮箱格式不正确',
        'email.unique' => '邮箱已存在',
        'real_name.require' => '真实姓名不能为空',
        'real_name.chs' => '真实姓名只能包含中文字符',
        'real_name.length' => '真实姓名长度必须在2-10个字符之间',
        'id_card.require' => '身份证号不能为空',
        'id_card.idCard' => '身份证号格式不正确',
        'account.require' => '账号不能为空',
        'old_password.require' => '原密码不能为空',
        'new_password.require' => '新密码不能为空',
        'new_password.length' => '新密码长度必须在6-20个字符之间',
        'invitation_code.alphaNum' => '邀请码只能包含字母和数字',
        'invitation_code.length' => '邀请码长度必须为8位'
    ];

    protected $scene = [
        'register' => ['username', 'password', 'phone', 'email', 'invitation_code'],
        'login' => ['account', 'password'],
        'update' => ['real_name', 'phone', 'email'],
        'changePassword' => ['old_password', 'new_password'],
        'verify' => ['real_name', 'id_card']
    ];

    protected function sceneRegister()
    {
        return $this->remove('phone', 'unique:users')
                   ->remove('email', 'unique:users');
    }

    protected function sceneUpdate()
    {
        return $this->remove('real_name', 'require')
                   ->remove('phone', 'unique:users')
                   ->remove('email', 'unique:users');
    }
}