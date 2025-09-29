<?php

namespace app\admin\model;

use think\Model;
use think\model\concern\SoftDelete;

class Admin extends Model
{
    use SoftDelete;

    protected $table = 'admins';
    protected $pk = 'id';

    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = 0;

    protected $hidden = ['password', 'delete_time'];

    protected $type = [
        'status' => 'boolean',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    public function getStatusTextAttr($value, $data)
    {
        $status = [0 => '禁用', 1 => '正常'];
        return $status[$data['status']] ?? '未知';
    }

    public function getRoleTextAttr($value, $data)
    {
        $roles = [
            'super_admin' => '超级管理员',
            'admin' => '管理员',
            'operator' => '操作员'
        ];
        return $roles[$data['role']] ?? '未知';
    }

    public function checkPassword($password)
    {
        return password_verify($password, $this->password);
    }

    public function updateLoginInfo($ip = '')
    {
        $this->last_login_at = date('Y-m-d H:i:s');
        $this->last_login_ip = $ip;
        return $this->save();
    }

    public static function findByUsername($username)
    {
        return self::where('username', $username)->find();
    }
}