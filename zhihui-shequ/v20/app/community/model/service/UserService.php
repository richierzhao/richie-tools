<?php
/**
 * Created by PhpStorm.
 * Author: win7
 * Date Time: 2020/5/9 10:24
 */

namespace app\community\model\service;


use app\community\model\db\User;

class UserService
{

    /**
     * 获取信息
     * @author: wanziyang
     * @date_time:2020/5/9 10:25
     * @param array $where 查询条件
     * @param bool|string $field 查询字段
     * @return array|null|\think\Model
     */
    public function getUserOne($where,$field = true) {
        // 初始化 数据层
        $db_user = new User();
        $info = $db_user->getOne($where,$field);
        if (!$info || $info->isEmpty()) {
            $info = [];
        }
        return $info;
    }

    /**
     * 添加用户
     * @author lijie
     * @date_time 2020/09/01 10:52
     * @param $data
     * @return int|string
     */
    public function addUser($data)
    {
        $db_user = new User();
        $uid = $db_user->addOne($data);
        return $uid;
    }
}