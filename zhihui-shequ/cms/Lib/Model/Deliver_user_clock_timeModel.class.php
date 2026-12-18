<?php
class Deliver_user_clock_timeModel extends Model
{

    /**
     * 查询总条数
     */
    public function getOnlineTimeCount($where)
    {
        $data = $this->field('dt.uid')
                ->join(' as dt LEFT JOIN ' . C('DB_PREFIX') . 'deliver_user as d ON dt.uid = d.uid')
                ->group('uid')
                ->where($where)
                ->select();
        return count($data);
    }
 
    /**
     * 获取在线时间段列表
     */
    public function getOnlineTimeList($field, $where, $limit)
    { 
        $data = $this->field($field)
                ->join(' as dt LEFT JOIN ' . C('DB_PREFIX') . 'deliver_user as d ON dt.uid = d.uid')
                ->group('uid')
                ->where($where)
                ->order('dt.id DESC')
                ->limit($limit)
                ->select();
        return $data;
    }

    /**
     * 获取用户在线时间段列表
     * 
     */
    public function getUserOnlineTimeList($uid)
    {
        $field ='FROM_UNIXTIME(start_time, "%H:%i") as start,
                FROM_UNIXTIME(end_time, "%H:%i") as end,
                FROM_UNIXTIME(end_time, "%Y-%m-%d") as date'; 

        $where = array(
            'uid'   =>  $uid
        );
        return $this->field($field)->where($where)->order('date desc,start asc')->select();

    }
}