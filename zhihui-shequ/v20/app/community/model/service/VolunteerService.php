<?php
/**
 * Created by PhpStorm.
 * Author: wanziyang
 * Date Time: 2020/5/29 13:08
 */

namespace app\community\model\service;


use app\community\model\db\VolunteerActivity;
use app\community\model\db\VolunteerActivityJoin;
use think\facade\Db;

class VolunteerService
{

    public $volunteer_activity_status = [
        1 => '开启',
        0 => '关闭'
    ];
    public $volunteer_activity_join_status = [
        1 => '开启',
        2 => '关闭'
    ];

    /**
     * 获取志愿者活动列表
     * @author: wanziyang
     * @date_time: 2020/5/29 16:33
     * @param array $where
     * @param int $page
     * @param bool|string $field
     * @param string $order
     * @param int $page_size
     * @param int $bind_type
     * @return array|null|\think\Model
     */
    public function getLimitVolunteerActivityList($where,$page=0,$field =true,$order='sort DESC,activity_id ASC',$page_size=10,$bind_type=1) {

        $db_volunteer_activity = new VolunteerActivity();
        $list = $db_volunteer_activity->getLimitVolunteerActivityList($where,$page,$field, $order, $page_size);
        $count = $db_volunteer_activity->getLimitVolunteerActivityCount($where);
        if (!$list || $list->isEmpty()) {
            $list = [];
        } else {
            foreach($list as $key=>&$val) {
                if($bind_type == 1){
                    $list[$key]['label'] = '社区活动';
                }else{
                    $list[$key]['label'] = '街道活动';
                }
                unset($list[$key]['richText']);
                $val['status_txt'] = $this->volunteer_activity_status[$val['status']];
                $val['add_time_txt'] = date('Y-m-d',$val['add_time']);
                if ($val['max_num']<=0) {
                    $val['num_txt'] = '不限';
                } else {
                    $val['num_txt'] = $val['max_num'].'/'.(intval($val['max_num'])-intval($val['join_num']));
                }
                $val['start_end_time_txt'] = date('Y-m-d H:i',$val['start_time']) .'~' .date('Y-m-d H:i',$val['end_time']);
                $val['img'] = unserialize($val['img']);
                $img = $val['img'];
                if(!empty($val['img'])){
                    foreach ($img as $k=>$v){
                        $img[$k] = replace_file_domain($v);
                    }
                    $val['img'] = $img[0];
                }
            }
        }
        $out = [
            'list' => $list,
            'count' => $count ? $count : 0
        ];
        return $out;
    }

    /**
     * 获取活动详情
     * @author: wanziyang
     * @date_time: 2020/5/29 15:47
     * @param array $where
     * @param bool|string $field
     * @return array|null|\think\Model
     */
    public function getVolunteerActivity($where,$field =true) {
        $db_volunteer_activity = new VolunteerActivity();
        $info = $db_volunteer_activity->getOne($where, $field);
        if (!$info || $info->isEmpty()) {
            $info = [];
        } else {
            $info['status_txt'] = $this->volunteer_activity_status[$info['status']];
            $info['add_time_txt'] = date('Y-m-d H:i:s',$info['add_time']);
            $info['richText'] = htmlspecialchars_decode($info['richText']);
            if ($info['max_num']<=0) {
                $info['num_txt'] = '不限';
            } else {
                $info['num_txt'] = $info['max_num'].'/'.(intval($info['max_num'])-intval($info['join_num']));
            }
            if($info['close_time'] < time()){
                $info['is_allow'] = 0;
            }else{
                $info['is_allow'] = 1;
            }
            $info['start_time'] = date('Y-m-d H:i',$info['start_time']);
            $info['end_time'] = date('Y-m-d H:i',$info['end_time']);
            $info['close_time'] = date('Y-m-d H:i',$info['close_time']);
            $imgList = [];
            if($info['img']) {
                $img = unserialize($info['img']);
                if($img) {
                    foreach ($img as $key => $val) {
                        $imgList[] = [
                            'response'=>replace_file_domain($val),
                            'uid' => $key + 1,
                            'name' => 'image.jpg',
                            'status' => 'done',
                            'url' => replace_file_domain($val),
                            'url_path' => $val,
                        ];
                    }
                }
            }
            $info['imgList'] = $imgList;

        }
        return $info;
    }

    /**
     * 删除志愿者活动
     * @author: wanziyang
     * @date_time: 2020/5/29 16:17
     * @param array $where
     * @return bool
     */
    public function delVolunteerActivity($where) {
        $db_volunteer_activity = new VolunteerActivity();
        $del = $db_volunteer_activity->delOne($where);
        return $del;
    }

    /**
     * 添加编辑志愿者活动
     * @author: wanziyang
     * @date_time: 2020/5/ ${TIME}
     * @param $data
     * @return bool
     * @throws \think\Exception
     */
    public function addAndEditVolunteer($data) {
        $db_volunteer_activity = new VolunteerActivity();
        if ($data && isset($data['activity_id']) && $data['activity_id']>0) {
            $where_activity = [];
            $where_activity[] = ['activity_id', '=', $data['activity_id']];
            $info = $db_volunteer_activity->getOne($where_activity);
            if(!$info || $info->isEmpty()) {
                throw new \think\Exception("编辑的活动不存在");
            }
            unset($data['activity_id']);
            $data['last_time'] = time();
            $set = $db_volunteer_activity->saveOne($where_activity,$data);
        } else {
            $data['add_time'] = time();
            $data['last_time'] = time();
            $set = $db_volunteer_activity->addOne($data);
        }
        return $set;
    }


    /**
     * 获取志愿者活动加入列表
     * @author: wanziyang
     * @date_time: 2020/5/29 16:33
     * @param array $where
     * @param int $page
     * @param bool|string $field
     * @param string $order
     * @param int $page_size
     * @return array|null|\think\Model
     */
    public function getLimitVolunteerActivityJoinList($where,$page=0,$field =true,$order='join_id ASC',$page_size=10) {

        $db_volunteer_activity_join = new VolunteerActivityJoin();
        $db_volunteer_activity = new VolunteerActivity();
        $list = $db_volunteer_activity_join->getLimitVolunteerActivityJoinList($where,$page,$field, $order, $page_size);
        $count = $db_volunteer_activity_join->getLimitVolunteerActivityJoinCount($where);
        if (!$list || $list->isEmpty()) {
            $list = [];
        } else {
            foreach($list as $key=>&$val) {
                $map = [];
                $map[] = ['activity_id','=',$val['activity_id']];
                $activity = $db_volunteer_activity->getOne($map,'active_name,is_need');
                $val['join_status_txt'] = $this->volunteer_activity_join_status[$val['join_status']];
                $val['join_add_time_txt'] = date('Y-m-d H:i:s',$val['join_add_time']);
                $val['active_name'] = $activity['active_name'];
                $val['active_is_need'] = $activity['is_need'];
            }
        }
        $out = [
            'list' => $list,
            'count' => $count ? $count : 0
        ];
        return $out;
    }


    /**
     * 获取活动加入详情
     * @author: wanziyang
     * @date_time: 2020/5/29 17:01
     * @param array $where
     * @param bool|string $field
     * @return array|null|\think\Model
     */
    public function getVolunteerActivityJoin($where,$field =true) {
        $db_volunteer_activity_join = new VolunteerActivityJoin();
        $info = $db_volunteer_activity_join->getOne($where, $field);
        if (!$info || $info->isEmpty()) {
            $info = [];
        } else {
            if (isset($info['status'])) {
                $info['status_txt'] = $this->volunteer_activity_status[$info['status']];
            }
            if (isset($info['add_time'])) {
                $info['add_time_txt'] = date('Y-m-d H:i:s',$info['add_time']);
            }
            if (isset($info['richText'])) {
                $info['richText'] = htmlspecialchars_decode($info['richText']);
            }
            if (isset($info['max_num'])) {
                if ($info['max_num']<=0) {
                    $info['num_txt'] = '不限';
                } else {
                    $info['num_txt'] = $info['max_num'].'/'.(intval($info['max_num'])-intval($info['join_num']));
                }
            }
            if (isset($info['start_time'])) {
                $info['start_time'] = date('Y-m-d H:i:s',$info['start_time']);
            }
            if (isset($info['end_time'])) {
                $info['end_time'] = date('Y-m-d H:i:s',$info['end_time']);
            }
        }
        return $info;
    }

    /**
     * 志愿者活动报名
     * @author lijie
     * @date_time 2020/09/09
     * @param $data
     * @return int|string
     */
    public function addVolunteerActivityJoin($data)
    {
        $db_volunteer_activity_join = new VolunteerActivityJoin();
        $res = $db_volunteer_activity_join->addOne($data);
        return $res;
    }

    /**
     * 报名人数+1
     * @param $where
     * @return mixed
     */
    public function setOne($where)
    {
        $db_volunteer_activity = new VolunteerActivity();
        $res = $db_volunteer_activity->setOne($where);
        return $res;
    }

    /**
     * Notes: 修改
     * @param $join_id
     * @param $data
     * @return bool
     */
    public function editActivityJoin($join_id,$data)
    {
        $db_volunteer_activity = new VolunteerActivity();
        $where[] = ['join_id','=',$join_id];
        $db_volunteer_activity_join = new VolunteerActivityJoin();
        $info = $db_volunteer_activity_join->getOne($where,'activity_id');
        $map[] = ['activity_id','=',$info['activity_id']];
        $activity_info = $db_volunteer_activity->getOne($map,'is_need');
        if($activity_info['is_need'] == 1 && !$data['join_id_card']){
            throw new \think\Exception("请填写身份证号");
        }
        $res = $db_volunteer_activity_join->saveOne($where,$data);
        return $res;
    }

    /**
     * 获取志愿者活动报名数量
     * @author lijie
     * @date_time 2020/12/05
     * @param $where
     * @return array|\think\Model|null
     */
    public function getVolunteerJoinCount($where)
    {
        $db_volunteer_activity_join = new VolunteerActivityJoin();
        $count = $db_volunteer_activity_join->getLimitVolunteerActivityJoinCount($where);
        return $count;
    }


    //todo 删除报名数据
    public function delActivityJoin($join_id,$data)
    {
        $db_volunteer_activity = new VolunteerActivity();
        $where[] = ['join_id','=',$join_id];
        $db_volunteer_activity_join = new VolunteerActivityJoin();
        $info = $db_volunteer_activity_join->getOne($where,'activity_id');
        if(empty($info)){
            throw new \think\Exception("该报名信息不存在");
        }
        $map[] = ['activity_id','=',$info['activity_id']];
        $activity_info = $db_volunteer_activity->getOne($map,'is_need,join_num');
        if(!$activity_info){
            throw new \think\Exception("该数据不存在");
        }
        Db::startTrans();
        try {
            $db_volunteer_activity_join->saveOne($where,$data);
            if(intval($activity_info['join_num']) > 0){
                $db_volunteer_activity->decNum($map);
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw new \think\Exception($e->getMessage());
        }
        return true;
    }


    /**
     * 获取报名信息
     * @author: liukezhu
     * @date : 2022/6/24
     * @param $join_id
     * @param $activity_id
     * @return mixed
     * @throws \think\Exception
     */
    public function getActiveJoinInfo($join_id, $activity_id){
        $where[] = ['a.join_id','=',$join_id];
        $where[] = ['a.activity_id','=',$activity_id];
        $info = (new VolunteerActivityJoin())->getOnes($where,'a.join_id,a.activity_id,a.join_name,a.join_phone,a.join_id_card,b.active_name,a.join_remark,a.join_status');
        if(empty($info)){
            throw new \think\Exception("该报名信息不存在");
        }
        return $info;
    }
}