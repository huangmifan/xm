<?php

namespace app\admin\controller;

use app\BaseController as ThinkBaseController;
use app\admin\model\Admin;
use app\api\service\JwtService;
use think\facade\Request;

class BaseController extends ThinkBaseController
{
    protected $admin;
    protected $adminId;
    protected $noAuthActions = ['login', 'logout'];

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

        // 获取管理员信息
        $this->getAdminInfo();

        // 权限验证
        $action = Request::action();
        if (!in_array($action, $this->noAuthActions)) {
            $check = $this->requireAuth();
            if ($check) return $check;
        }
    }

    protected function getAdminInfo()
    {
        $token = Request::header('token') ?: Request::param('token');

        if ($token) {
            $payload = JwtService::verifyToken($token);
            if ($payload && isset($payload['admin_id'])) {
                $this->adminId = $payload['admin_id'];
                $this->admin = Admin::find($this->adminId);
            }
        }
    }

    protected function getAdminId()
    {
        return $this->adminId;
    }

    protected function getAdmin()
    {
        return $this->admin;
    }

    protected function requireAuth()
    {
        if (!$this->admin) {
            return $this->error('请先登录', 401);
        }

        if ($this->admin->status != 1) {
            return $this->error('账号已被禁用', 403);
        }

        return null;
    }

    protected function requireSuperAdmin()
    {
        $check = $this->requireAuth();
        if ($check) return $check;

        if ($this->admin->role != 'super_admin') {
            return $this->error('权限不足', 403);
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