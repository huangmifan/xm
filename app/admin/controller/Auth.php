<?php

namespace app\admin\controller;

use app\admin\model\Admin;
use app\admin\validate\AdminValidate;
use app\api\service\JwtService;
use think\facade\Request;

class Auth extends BaseController
{
    public function login()
    {
        $data = Request::only(['username', 'password']);

        $validate = new AdminValidate();
        if (!$validate->scene('login')->check($data)) {
            return $this->error($validate->getError());
        }

        $admin = Admin::findByUsername($data['username']);
        if (!$admin) {
            return $this->error('用户名或密码错误');
        }

        if ($admin->status != 1) {
            return $this->error('账号已被禁用');
        }

        if (!$admin->checkPassword($data['password'])) {
            return $this->error('用户名或密码错误');
        }

        $admin->updateLoginInfo(Request::ip());

        $token = $this->generateAdminToken($admin->id);

        return $this->success('登录成功', [
            'admin' => $admin->hidden(['password'])->toArray(),
            'token' => $token
        ]);
    }

    public function logout()
    {
        $adminId = $this->getAdminId();
        if ($adminId) {
            $this->revokeAdminToken($adminId);
        }
        return $this->success('退出成功');
    }

    public function profile()
    {
        $admin = $this->getAdmin();
        if (!$admin) {
            return $this->error('管理员不存在', 401);
        }

        return $this->success('获取成功', $admin->hidden(['password'])->toArray());
    }

    public function updateProfile()
    {
        $admin = $this->getAdmin();
        if (!$admin) {
            return $this->error('管理员不存在', 401);
        }

        $data = Request::only(['real_name', 'avatar']);

        if (!empty($data['real_name'])) {
            $admin->real_name = $data['real_name'];
        }

        if (!empty($data['avatar'])) {
            $admin->avatar = $data['avatar'];
        }

        if ($admin->save()) {
            return $this->success('更新成功', $admin->hidden(['password'])->toArray());
        }

        return $this->error('更新失败');
    }

    public function changePassword()
    {
        $admin = $this->getAdmin();
        if (!$admin) {
            return $this->error('管理员不存在', 401);
        }

        $data = Request::only(['old_password', 'new_password']);

        $validate = new AdminValidate();
        if (!$validate->scene('changePassword')->check($data)) {
            return $this->error($validate->getError());
        }

        if (!$admin->checkPassword($data['old_password'])) {
            return $this->error('原密码错误');
        }

        $admin->password = $data['new_password'];
        if ($admin->save()) {
            return $this->success('密码修改成功');
        }

        return $this->error('密码修改失败');
    }

    private function generateAdminToken($adminId)
    {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        $payload = [
            'admin_id' => $adminId,
            'iat' => time(),
            'exp' => time() + 8 * 3600 // 8小时过期
        ];

        return JwtService::generateToken($adminId, $payload);
    }

    private function revokeAdminToken($adminId)
    {
        return JwtService::revokeToken($adminId);
    }
}