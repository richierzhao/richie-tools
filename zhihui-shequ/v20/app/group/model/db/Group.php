<?php

/**
 * 团购
 * Created by PhpStorm.
 * Author: wanziyang
 * Date Time: 2020/6/10 19:12
 */
namespace app\group\model\db;

use think\Model;
use think\facade\Db;
class Group extends Model
{
	use \app\common\model\db\db_trait\CommonFunc;
    /**
     * 获取单个数据信息
     * @author: wanziyang
     * @date_time:  2020/6/15 11:27
     * @param array $where 查询条件
     * @param bool $field 需要查询的字段 默认查询所有
     * @return array|null|Model
     */
    public function getOne($where,$field =true){
        $info = $this->field($field)->where($where)->find();
        return $info;
    }

    /**
     * 根据条件返回订单列表
     * @param $where array 条件
     * @param $order array 排序
     * @return array|bool|Model|null
     */
    public function getGroupGoodsListByJoin($where, $field, $order, $page, $pageSize) {

        // 表前缀
        $prefix = config('database.connections.mysql.prefix');
        if($pageSize==0){
            $result = $this ->alias('g')
                ->where($where)
                ->field($field)
                ->leftJoin($prefix.'merchant m','m.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_specifications s','s.group_id = g.group_id')
                ->order($order)
                ->group('g.group_id')
                ->select();

        }else{
            $result = $this ->alias('g')
                ->where($where)
                ->field($field)
                ->leftJoin($prefix.'merchant m','m.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_specifications s','s.group_id = g.group_id')
                ->order($order)
                ->group('g.group_id')
                ->page($page,$pageSize)
                ->select();

        }
        return $result;
    }

    /**
     * 根据条件返回订单列表
     * @param $where array 条件
     * @param $order array 排序
     * @return array|bool|Model|null
     */
    public function getGroupGoodsListByJoin1($where, $field, $order, $page, $pageSize) {

        // 表前缀
        $prefix = config('database.connections.mysql.prefix');
        if($pageSize==0){
            $result = $this ->alias('g')
                ->where($where)
                ->field($field)
                ->leftJoin($prefix.'merchant m','m.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_specifications s','s.group_id = g.group_id')
                ->leftJoin($prefix.'merchant_store ms','ms.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_store gs','g.group_id = gs.group_id')
                ->order($order)
                ->group('g.group_id')
                ->select();

        }else{
            $result = $this ->alias('g')
                ->where($where)
                ->field($field)
                ->leftJoin($prefix.'merchant m','m.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_specifications s','s.group_id = g.group_id')
                ->leftJoin($prefix.'merchant_store ms','ms.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_store gs','g.group_id = gs.group_id')
                ->order($order)
                ->group('g.group_id')
                ->page($page,$pageSize)
                ->select();

        }
        return $result;
    }
    /**
     * 根据条件返回订单列表
     * @param $where array 条件
     * @param $order array 排序
     * @return array|bool|Model|null
     */
    public function getGroupCategoryListByJoin($where, $field, $order, $page, $pageSize) {

        // 表前缀
        $prefix = config('database.connections.mysql.prefix');
        if($pageSize==0){
            $result = $this ->alias('g')
                ->where($where)
                ->field($field)
                ->leftJoin($prefix.'group_category c','g.cat_id = c.cat_id')
                ->order($order)
                ->group('g.cat_id')
                ->select();

        }else{
            $result = $this ->alias('g')
                ->where($where)
                ->field($field)
                ->leftJoin($prefix.'group_category c','g.cat_id = c.cat_id')
                ->order($order)
                ->group('g.cat_id')
                ->page($page,$pageSize)
                ->select();

        }

        return $result;
    }


    /**
     * 根据条件返回总数
     * @param $where array 条件
     * @return array|bool|Model|null
     */
    public function getGroupGoodsCountByJoin($where) {
        // 表前缀
        $prefix = config('database.connections.mysql.prefix');

        $result = $this ->alias('g')
                ->where($where)
                ->leftJoin($prefix.'merchant m','m.mer_id = g.mer_id')
                ->leftJoin($prefix.'group_specifications s','s.group_id = g.group_id')
                ->count();
        return $result;
    }

    /**
     * 根据条件返回总数
     * @param $where array 条件
     * @return array|bool|Model|null
     */
    public function getGroupGoodsCountByJoin1($where) {
        // 表前缀
        $prefix = config('database.connections.mysql.prefix');

        $result = $this ->alias('g')
            ->where($where)
            ->leftJoin($prefix.'merchant m','m.mer_id = g.mer_id')
            ->leftJoin($prefix.'group_specifications s','s.group_id = g.group_id')
            ->leftJoin($prefix.'merchant_store ms','ms.mer_id = g.mer_id')
            ->leftJoin($prefix.'group_store gs','gs.store_id = ms.store_id')
            ->group('g.group_id')
            ->count();
        return $result;
    }

    /**
     * 根据条件返回总数
     * @param $where array 条件
     * @return array|bool|Model|null
     */
    public function getGroupCountBy($where, $field) {

        $rs = $this->where($where)->field($field)->group('mer_id')->select();

        if (!empty($rs)) {
            $result = $rs->toArray();
        } else {
            return [];
        }
        return $result;
    }

    //获取特价拼团
    public function getGroupsDistance($where, $lng, $lat, $page, $limit, $order)
    {
        empty($order) ? $sort = 's.score_mean DESC,s.sale_count DESC' : $sort = $order;
        // 表前缀
        $prefix = config('database.connections.mysql.prefix');
        $time = time();
//        AND s.begin_time < {$time}
//        AND s.end_time > {$time}
        $sql = "SELECT s.*,m.name as merchant_name,c.cat_name,
            ACOS(
                SIN(({$lat} * 3.1415) / 180) * SIN((s.`lat` * 3.1415) / 180) + COS(({$lat} * 3.1415) / 180) * COS((s.`lat` * 3.1415) / 180) * COS(
                    ({$lng} * 3.1415) / 180 - (s.`long` * 3.1415) / 180
                )
            ) * 6370.996 AS distance
        FROM
            `{$prefix}group` AS s
        LEFT JOIN {$prefix}merchant AS m ON s.mer_id = m.mer_id
        LEFT JOIN {$prefix}group_category AS c ON s.cat_fid = c.cat_id
        WHERE
            {$where}
        AND s.`status` = 1
        AND  s.pin_num > 2
        ORDER BY {$sort} LIMIT {$page},{$limit} ";
        $list = $this->query($sql);
        return $list;
    }
    //得到店铺下的团购
    public function platRecommendGroupList($where,$field,$order){
        $prefix = config('database.connections.mysql.prefix');
        $result = $this ->alias('g')
            ->where($where)
            ->field($field)
            ->join($prefix.'group_store gs','g.group_id = gs.group_id')
            ->order($order)
            ->select()->toArray();
        return $result;
    }

    /**
     * @param $where
     * @param $field
     * @return array
     * 团购名称
     */
    public function getGroupName($where,$field){
        $ret=(new Group())->where($where)->value($field);
        return $ret;
    }
    /**
     * 获取使用时间限制描述
     *
     * @param int $isGeneral
     * @return void
     * @author: 张涛
     * @date: 2021/05/11
     */
    public function getIsGeneralDesc($isGeneral)
    {
        $desc = [
            '0' => L_('周末、法定节假日通用'),
            '1' => L_('周末不能使用'),
            '2' => L_('法定节假日不能使用'),
            '3' => L_('周末、法定节假日不能通用'),
        ];
        return $desc[$isGeneral] ?? '';
    }
}