<?php


namespace app\community\model\service;
use app\community\model\db\HouseVillageVisitor as HouseVillageVisitorModel;

class HouseVillageVisitorService
{
    public $model = '';

    public function __construct()
    {
        $this->model = new HouseVillageVisitorModel();
    }

    /**
     * 添加访客记录
     * @author lijie
     * @date_time 2020/07/13
     * @param $data
     * @return int|string
     */
    public function addVisitor($data)
    {
        $res = $this->model->addOne($data);
        return $res;
    }

    /**
     * 根据条件获取访客列表
     * @author lijie
     * @date_time 2020/07/13
     * @param $where
     * @param $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return \think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getVisitorLists($where,$field,$page=1,$limit=15,$order='id DESC')
    {
        $data = $this->model->getLists($where,$field,$page,$limit,$order);
        foreach ($data as $k=>$v){
            $data[$k]['add_time_txt'] = date('Y-m-d H:i:s',$v['add_time']);
            $data[$k]['pass_time_txt'] = date('Y-m-d H:i:s',$v['pass_time']);
            if($v['visitor_type'] == 1){
                $data[$k]['color'] = '#ff5d5e';
                $data[$k]['visitor_type'] = '亲属';
            }elseif ($v['visitor_type'] == 2){
                $data[$k]['color'] = '#ffa200';
                $data[$k]['visitor_type'] = '朋友';
            }elseif ($v['visitor_type'] == 3){
                $data[$k]['color'] = '#1ed19f';
                $data[$k]['visitor_type'] = '同事';
            }else{
                $data[$k]['color'] = '#56638d';
                $data[$k]['visitor_type'] = '其他';
            }
        }
        return $data;
    }

    /**
     * 更改访客记录状态
     * @author lijie
     * @date_time 2020/07/13
     * @param $where
     * @param $save
     * @return bool
     */
    public function updateVisitorStatus($where,$save)
    {
        $res = $this->model->saveOne($where,$save);
        return $res;
    }

    /**
     * 获取访客和主人信息
     * @author lijie
     * @date_time 2020/09/02 9:45
     * @param $where
     * @param string $field
     * @return mixed
     */
    public function getVisitorInfo($where,$field='v.visitor_name,v.visitor_phone,v.owner_name,v.owner_phone,v.owner_address,hvb.type')
    {
        $data = $this->model->getOne($where,$field);
        if($data){
            $data['add_time'] = date('Y-m-d',$data['add_time']);
            switch ($data['type']){
                case 0:
                    $data['type'] = '房主';
                    break;
                case 1:
                    $data['type'] = '家属';
                    break;
                case 2:
                    $data['type'] = '租客';
                    break;
                default:
                    $data['type'] = '房主';
            }
        }
        return $data;
    }

    /**
     * 删除访客
     * @author lijie
     * @date_time 2020/11/16
     * @param $where
     * @return bool
     * @throws \Exception
     */
    public function delVisitor($where)
    {
        $res = $this->model->delOne($where);
        return $res;
    }

    /**
     * 获取访客数量
     * @author lijie
     * @date_time 2020/12/05
     * @param $where
     * @return int
     */
    public function getVisitorNum($where)
    {
        $count = $this->model->getVisitorCount($where);
        return $count;
    }
}