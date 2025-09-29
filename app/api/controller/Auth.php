<?php

namespace app\api\controller;

use app\api\model\User;
use app\api\validate\UserValidate;
use app\api\service\JwtService;
use think\facade\Cache;
use think\facade\Request;

class Auth extends BaseController
{
    public function register()
    {
        $data = Request::only(['username', 'password', 'phone', 'email', 'invitation_code']);

        $validate = new UserValidate();
        if (!$validate->scene('register')->check($data)) {
            return $this->error($validate->getError());
        }

        if (User::where('username', $data['username'])->find()) {
            return $this->error('用户名已存在');
        }

        if (isset($data['phone']) && User::where('phone', $data['phone'])->find()) {
            return $this->error('手机号已注册');
        }

        if (isset($data['email']) && User::where('email', $data['email'])->find()) {
            return $this->error('邮箱已注册');
        }

        $parentUser = null;
        if (!empty($data['invitation_code'])) {
            $parentUser = User::where('invitation_code', $data['invitation_code'])->find();
            if (!$parentUser) {
                return $this->error('邀请码无效');
            }
        }

        $user = new User();
        $user->username = $data['username'];
        $user->password = $data['password'];
        $user->phone = $data['phone'] ?? null;
        $user->email = $data['email'] ?? null;
        $user->parent_id = $parentUser ? $parentUser->id : 0;
        $user->level = $parentUser ? min($parentUser->level + 1, 5) : 1;
        $user->commission_rate = $this->getCommissionRate($user->level);
        $user->invitation_code = $user->generateInvitationCode();
        $user->status = 1;

        if ($user->save()) {
            $token = JwtService::generateToken($user->id);
            return $this->success('注册成功', [
                'user' => $user->hidden(['password'])->toArray(),
                'token' => $token
            ]);
        }

        return $this->error('注册失败');
    }

    public function login()
    {
        $data = Request::only(['account', 'password']);

        $validate = new UserValidate();
        if (!$validate->scene('login')->check($data)) {
            return $this->error($validate->getError());
        }

        $user = User::findByUsernameOrPhone($data['account']);
        if (!$user) {
            return $this->error('用户不存在');
        }

        if ($user->status != 1) {
            return $this->error('账号已被禁用');
        }

        if (!$user->checkPassword($data['password'])) {
            return $this->error('密码错误');
        }

        $token = JwtService::generateToken($user->id);

        return $this->success('登录成功', [
            'user' => $user->hidden(['password'])->toArray(),
            'token' => $token
        ]);
    }

    public function logout()
    {
        $userId = $this->getUserId();
        JwtService::revokeToken($userId);
        return $this->success('退出成功');
    }

    public function profile()
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->error('用户不存在', 401);
        }

        $profile = $user->hidden(['password'])->toArray();
        $profile['team_count'] = $user->getTeamCount();
        $profile['total_team_orders'] = $user->getTotalTeamOrders();

        return $this->success('获取成功', $profile);
    }

    public function updateProfile()
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->error('用户不存在', 401);
        }

        $data = Request::only(['real_name', 'phone', 'email', 'avatar']);

        $validate = new UserValidate();
        if (!$validate->scene('update')->check($data)) {
            return $this->error($validate->getError());
        }

        if (isset($data['phone']) && $data['phone'] != $user->phone) {
            if (User::where('phone', $data['phone'])->where('id', '<>', $user->id)->find()) {
                return $this->error('手机号已被其他用户使用');
            }
        }

        if (isset($data['email']) && $data['email'] != $user->email) {
            if (User::where('email', $data['email'])->where('id', '<>', $user->id)->find()) {
                return $this->error('邮箱已被其他用户使用');
            }
        }

        foreach ($data as $key => $value) {
            $user->$key = $value;
        }

        if ($user->save()) {
            return $this->success('更新成功', $user->hidden(['password'])->toArray());
        }

        return $this->error('更新失败');
    }

    public function changePassword()
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->error('用户不存在', 401);
        }

        $data = Request::only(['old_password', 'new_password']);

        $validate = new UserValidate();
        if (!$validate->scene('changePassword')->check($data)) {
            return $this->error($validate->getError());
        }

        if (!$user->checkPassword($data['old_password'])) {
            return $this->error('原密码错误');
        }

        $user->password = $data['new_password'];
        if ($user->save()) {
            return $this->success('密码修改成功');
        }

        return $this->error('密码修改失败');
    }

    public function verifyIdentity()
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->error('用户不存在', 401);
        }

        $data = Request::only(['real_name', 'id_card']);

        $validate = new UserValidate();
        if (!$validate->scene('verify')->check($data)) {
            return $this->error($validate->getError());
        }

        if ($user->is_verified) {
            return $this->error('已通过实名认证，无需重复认证');
        }

        $user->real_name = $data['real_name'];
        $user->id_card = $data['id_card'];
        $user->is_verified = 1;

        if ($user->save()) {
            return $this->success('实名认证成功');
        }

        return $this->error('实名认证失败');
    }

    private function getCommissionRate($level)
    {
        $rates = [1 => 70, 2 => 2, 3 => 1, 4 => 1, 5 => 1];
        return $rates[$level] ?? 0;
    }
}