<?php

namespace app\api\model;

use think\Model;
use think\model\concern\SoftDelete;

class User extends Model
{
    use SoftDelete;

    protected $table = 'users';
    protected $pk = 'id';

    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = 0;

    protected $hidden = ['password', 'delete_time'];

    protected $type = [
        'level' => 'integer',
        'commission_rate' => 'float',
        'total_earnings' => 'float',
        'available_balance' => 'float',
        'frozen_balance' => 'float',
        'is_verified' => 'boolean',
        'status' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $json = [];
    protected $jsonAssoc = true;

    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    public function getStatusTextAttr($value, $data)
    {
        $status = [0 => '禁用', 1 => '正常'];
        return $status[$data['status']] ?? '未知';
    }

    public function getLevelTextAttr($value, $data)
    {
        $levels = [1 => '一级代理', 2 => '二级代理', 3 => '三级代理', 4 => '四级代理', 5 => '五级代理'];
        return $levels[$data['level']] ?? '普通用户';
    }

    public function getIsVerifiedTextAttr($value, $data)
    {
        return $data['is_verified'] ? '已认证' : '未认证';
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function computingOrders()
    {
        return $this->hasMany(UserComputingOrder::class, 'user_id');
    }

    public function dailyEarnings()
    {
        return $this->hasMany(DailyEarning::class, 'user_id');
    }

    public function referralEarnings()
    {
        return $this->hasMany(ReferralEarning::class, 'referrer_id');
    }

    public function fundFlows()
    {
        return $this->hasMany(FundFlow::class, 'user_id');
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(WithdrawalRequest::class, 'user_id');
    }

    public function generateInvitationCode()
    {
        do {
            $code = strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('invitation_code', $code)->find());

        return $code;
    }

    public function checkPassword($password)
    {
        return password_verify($password, $this->password);
    }

    public static function findByUsernameOrPhone($account)
    {
        return self::where('username', $account)
                  ->whereOr('phone', $account)
                  ->find();
    }

    public function updateBalance($amount, $type = 'available')
    {
        if ($type === 'available') {
            $this->available_balance += $amount;
        } elseif ($type === 'frozen') {
            $this->frozen_balance += $amount;
        }
        return $this->save();
    }

    public function getTeamCount()
    {
        $children = $this->children()->column('id');
        if (empty($children)) {
            return 0;
        }

        $count = count($children);
        foreach ($children as $childId) {
            $child = self::find($childId);
            if ($child) {
                $count += $child->getTeamCount();
            }
        }
        return $count;
    }

    public function getTotalTeamOrders()
    {
        $teamUserIds = $this->getAllTeamUserIds();
        return UserComputingOrder::whereIn('user_id', $teamUserIds)
                                ->where('pay_status', 1)
                                ->sum('total_amount');
    }

    private function getAllTeamUserIds($userIds = [])
    {
        if (empty($userIds)) {
            $userIds = [$this->id];
        }

        $children = $this->children()->column('id');
        if (!empty($children)) {
            $userIds = array_merge($userIds, $children);
            foreach ($children as $childId) {
                $child = self::find($childId);
                if ($child) {
                    $userIds = $child->getAllTeamUserIds($userIds);
                }
            }
        }

        return array_unique($userIds);
    }
}