<?php

namespace app\admin\validate;

use think\Validate;

class AdminValidate extends Validate
{
    protected $rule = [
        'username' => 'require|alphaDash|length:3,20|unique:admins',
        'password' => 'require|length:6,20',
        'real_name' => 'length:2,10',
        'role' => 'require|in:super_admin,admin,operator',
        'old_password' => 'require',
        'new_password' => 'require|length:6,20',
        'status' => 'in:0,1'
    ];

    protected $message = [
        'username.require' => '用户名不能为空',
        'username.alphaDash' => '用户名只能包含字母、数字、下划线和破折号',
        'username.length' => '用户名长度必须在3-20个字符之间',
        'username.unique' => '用户名已存在',
        'password.require' => '密码不能为空',
        'password.length' => '密码长度必须在6-20个字符之间',
        'real_name.length' => '真实姓名长度必须在2-10个字符之间',
        'role.require' => '角色不能为空',
        'role.in' => '角色值无效',
        'old_password.require' => '原密码不能为空',
        'new_password.require' => '新密码不能为空',
        'new_password.length' => '新密码长度必须在6-20个字符之间',
        'status.in' => '状态值无效'
    ];

    protected $scene = [
        'login' => ['username', 'password'],
        'create' => ['username', 'password', 'real_name', 'role'],
        'update' => ['real_name', 'role', 'status'],
        'changePassword' => ['old_password', 'new_password']
    ];

    protected function sceneCreate()
    {
        return $this->append('username', 'unique:admins');
    }

    protected function sceneUpdate()
    {
        return $this->remove('role', 'require');
    }
}