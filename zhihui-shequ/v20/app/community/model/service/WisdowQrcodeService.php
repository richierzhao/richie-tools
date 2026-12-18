<?php


namespace app\community\model\service;
use app\community\model\db\WisdomQrcode;
use app\community\model\db\WisdomQrcodeCate;
use app\community\model\db\WisdomQrcodePerson;
use app\community\model\db\WisdomQrcodeRecordLog;

class WisdowQrcodeService
{
    public $wisdomQrcodeCateModel = '';
    public $wisdomQrcodePersonModel = '';
    public $wisdomQrcodeRecordLogModel = '';
    public $wisdomQrcode = '';
    public function __construct()
    {
        $this->wisdomQrcodeCateModel = new WisdomQrcodeCate();
        $this->wisdomQrcodePersonModel = new WisdomQrcodePerson();
        $this->wisdomQrcodeRecordLogModel = new WisdomQrcodeRecordLog();
        $this->wisdomQrcode = new WisdomQrcode();
    }

    /**
     * 获取巡检列表
     * @author lijie
     * @date_time 2020/08/04 14:20
     * @param $where
     * @param bool $field
     * @return \think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getWisdomQrcodeCateList($where,$field=true)
    {
        $list = $this->wisdomQrcodeCateModel->getLists($where,$field);
        return $list;
    }
    public function getWisdomQrcodeCateLists($where,$field=true)
    {
        $list = $this->wisdomQrcodeCateModel->getSelect($where,$field);
        return $list;
    }
    /**
     * 取巡检人员
     * @author lijie
     * @date_time 2020/08/04 16:33
     * @param $where
     * @param bool $field
     * @return mixed
     */
    public function getWisdomQrcodePerson($where,$field=true)
    {
        $data = $this->wisdomQrcodePersonModel->getList($where,$field);
        return $data;
    }

    /**
     * 获取巡检记录数
     * @author lijie
     * @date_time 2020/08/04 16:49
     * @param $where
     * @return int
     */
    public function getRecordCount($where)
    {
        $count = $this->wisdomQrcodeRecordLogModel->getCount($where);
        return $count;
    }

    /**
     * 判断是否完成任务
     * @param $data 任务下的所有人员
     * @return bool
     */
    public function isComplete($data)
    {
        foreach ($data as $k=>$v){
            $where = array();
            if($v['record_type'] == 1){
                $where[] = ['cate_id','=',$v['cate_id']];
                $where[] = ['uid','=',$v['uid']];
                $time = strtotime(date('Y-m-d',time()));
                $where[] = ['add_time','>=',$time];
                $count = $this->getRecordCount($where);
                $count1 = $this->wisdomQrcode->getCount(['cate_id'=>$v['cate_id']]);
                if($count >= $count1)
                    $data[$k]['is_com'] = 1;
                else
                    $data[$k]['is_com'] = 0;
            }elseif ($v['record_type'] == 2){
                $where[] = ['cate_id','=',$v['cate_id']];
                $where[] = ['uid','=',$v['uid']];
                $time = mktime(0,0,0,date('m'),date('d')-date('w')+1,date('y'));
                $where[] = ['add_time','>=',$time];
                $count = $this->getRecordCount($where);
                $count1 = $this->wisdomQrcode->getCount(['cate_id'=>$v['cate_id']]);
                if($count >= count(explode(',',$v['record_time']))*$count1)
                    $data[$k]['is_com'] = 1;
                else
                    $data[$k]['is_com'] = 0;
            }elseif($v['record_type'] == 3){
                $where[] = ['cate_id','=',$v['cate_id']];
                $where[] = ['uid','=',$v['uid']];
                $time = mktime(0,0,0,date('m'),1,date('Y'));
                $where[] = ['add_time','>=',$time];
                $count = $this->getRecordCount($where);
                $count1 = $this->wisdomQrcode->getCount(['cate_id'=>$v['cate_id']]);
                if($count >= count(explode(',',$v['record_time']))*$count1)
                    $data[$k]['is_com'] = 1;
                else
                    $data[$k]['is_com'] = 0;
            }
        }
        $group1 = array();
        $group2 = array();
        $group3 = array();
        foreach ($data as $key=>$value){
            if($value['record_type'] == 1)
                $group1[$key] = $value;
            if($value['record_type'] == 2)
                $group2[$key] = $value;
            if($value['record_type'] == 3)
                $group3[$key] = $value;
        }
        if(count($group1) >= 1){
            $res = $this->is_com($group1);
            return $res;
        }
        if(count($group2) >= 1){
            $res = $this->is_com($group2);
            return $res;
        }
        if(count($group3) >= 1){
            $res = $this->is_com($group3);
            return $res;
        }
        return false;
    }

    /**
     * 判断分组是否有完成任务的
     * @author lijie
     * @date_time 2020/08/04 17:29
     * @param $group
     * @return bool
     */
    public function is_com($group)
    {
        foreach ($group as $k=>$v){
            if($v['is_com'] == 1)
                return true;
        }
        return false;
    }
}