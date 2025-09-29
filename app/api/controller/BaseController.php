<?php

namespace app\api\controller;

use app\BaseController as ThinkBaseController;
use app\api\model\User;
use app\api\service\JwtService;
use think\facade\Request;

class BaseController extends ThinkBaseController
{
    protected $user;
    protected $userId;

    public function initialize()
    {
        parent::initialize();

        // 设置跨域
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization, token');

        // 处理OPTIONS预检请求
        if (Request::method() == 'OPTIONS') {
            http_response_code(200);
            exit();
        }

        // 获取用户信息
        $this->getUserInfo();
    }

    protected function getUserInfo()
    {
        $token = Request::header('token') ?: Request::param('token');

        if ($token) {
            $payload = JwtService::verifyToken($token);
            if ($payload) {
                $this->userId = $payload['user_id'];
                $this->user = User::find($this->userId);
            }
        }
    }

    protected function getUserId()
    {
        return $this->userId;
    }

    protected function getUser()
    {
        return $this->user;
    }

    protected function requireAuth()
    {
        if (!$this->user) {
            return $this->error('请先登录', 401);
        }

        if ($this->user->status != 1) {
            return $this->error('账号已被禁用', 403);
        }

        return null;
    }

    protected function success($msg = '操作成功', $data = [], $code = 200)
    {
        return json([
            'code' => 1,
            'msg' => $msg,
            'data' => $data,
            'timestamp' => time()
        ], $code);
    }

    protected function error($msg = '操作失败', $code = 400, $data = [])
    {
        return json([
            'code' => 0,
            'msg' => $msg,
            'data' => $data,
            'timestamp' => time()
        ], $code);
    }

    protected function paginate($data, $total, $page, $limit)
    {
        return [
            'list' => $data,
            'total' => $total,
            'page' => (int) $page,
            'limit' => (int) $limit,
            'pages' => (int) ceil($total / $limit)
        ];
    }
}