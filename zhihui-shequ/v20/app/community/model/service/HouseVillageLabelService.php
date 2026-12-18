<?php
/**
 *======================================================
 * Created by : PhpStorm
 * User: zhanghan
 * Date: 2021/11/9
 * Time: 13:27
 *======================================================
 */

namespace app\community\model\service;



use app\community\model\db\HouseAdminGroupLabelRelation;
use app\community\model\db\HouseVillageLabel;
use app\community\model\db\HouseVillageLabelCat;
use app\community\model\db\HouseVillageUserLabelBind;

class HouseVillageLabelService
{
    public $label_type = ['政治面貌','特殊人群','重点人群','关怀对象'];

    /**
     * 获取小区用户标签列表
     * @param $village_id
     * @param string $field
     * @param bool $group
     * @param int $page
     * @param int $limit
     * @return array|array[]
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getHouseVillageLabel($village_id,$field = '*',$page = 0,$limit = 10){
        $where = [];
        $where[] = ['village_id','=',$village_id];
        $where[] = ['is_delete','=',0];
        $where[] = ['cat_id','=',0];
        // 获取标签总数
        $house_village_label = new HouseVillageLabel();
        $house_village_label_num = $house_village_label->getHouseVillageLabelCount($where);
        // 获取标签列表
        $house_village_label_data = $house_village_label->getHouseVillageLabel($where,$field,'id DESC',$page,$limit);
        $data = [];
        if(!empty($house_village_label_data)){
            foreach ($house_village_label_data as &$value){
                $value['label_type'] = $this->label_type[$value['label_type']];
                $value['create_at'] = date('Y-m-d H:i:s',$value['create_at']);
            }
        }
        $data['list'] = $house_village_label_data;
        $data['count'] = $house_village_label_num;
        $data['total_limit'] = $limit;
        return $data;
    }

    /**
     * 获取用户标签列表 分组
     * @param $village_id
     * @param $bind_id
     * @param $field
     * @return array|array[]
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getHouseVillageUserLabel($village_id,$bind_id,$field,$whereArr=array()){
        $oderby='id desc';
        if(!empty($whereArr) && isset($whereArr['oderby'])){
            $oderby=$whereArr['oderby'];
            unset($whereArr['oderby']);
        }
        $where = $whereArr;
        $where[] = ['village_id','=',$village_id];
        $where[] = ['is_delete','=',0];
        $where[] = ['cat_id','=',0];
        // 获取标签列表
        $house_village_label = new HouseVillageLabel();
        $house_village_label_data = $house_village_label->getHouseVillageLabel($where,$field,$oderby);
        // 获取用户绑定标签
        $user_label_arr=array();
        if(!empty($bind_id) && $bind_id>0){
            $where_user = [];
            $where_user[] = ['ulb.bind_id','=',$bind_id];
            $where_user[] = ['ulb.is_delete','=',0];
            $house_village_user_label_bind = new HouseVillageUserLabelBind();
            $house_village_user_label_bind_data = $house_village_user_label_bind->getUserLabelList($where_user,'ulb.village_label_id');
            $user_label_arr = array_column($house_village_user_label_bind_data,'village_label_id');
        }
        $data = [];
        // 按类型分组    0是政治面貌 1是特殊人群 2是重点人群 3是弱势群体 4是关怀对象
        if(!empty($house_village_label_data)){
            foreach ($house_village_label_data as $value){
                $value['is_checked'] = false;
                if(!empty($user_label_arr) && in_array($value['id'],$user_label_arr)){
                    $value['is_checked'] = true;
                }
                $value['create_at'] = date('Y-m-d H:i:s',$value['create_at']);
                $data[$value['label_type']][] = $value;
            }
        }
        $return_data = [
            'political_outlook' => isset($data[0]) ? $data[0] : [],
            'special_population' => isset($data[1]) ? $data[1] : [],
            'key_population' => isset($data[2]) ? $data[2] : [],
            'care_object' => isset($data[3]) ? $data[3] : []
        ];
        $return_data['list'] = array_merge($return_data['special_population'],$return_data['key_population'],$return_data['care_object']);
        return $return_data;
    }

    /**
     * 新增、编辑标签
     * @param $type
     * @param $where
     * @param $data
     * @return bool
     */
    public function changeHouseVillageLabel($type,$where,$data){
        $house_village_label = new HouseVillageLabel();
        return $house_village_label->changeHouseVillageLabel($type,$where,$data);
    }

    /**
     * 获取标签详情
     * @param $where
     * @param $field
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getHouseVillageLabelInfo($where,$field){
        $house_village_label = new HouseVillageLabel();
        $data = $house_village_label->getHouseVillageLabelInfo($where,$field);
        $data['label_type'] = $this->label_type[$data['label_type']];
        return $data;
    }


    /**
     * 查询权限标签分组
     * @author: liukezhu
     * @date : 2022/3/24
     * @param $village_id
     * @return \think\Collection
     */
    public function getPowerLabelAll($village_id){
        $where[] = ['c.cat_function','=','power'];
        $where[] = ['c.status','=',1];
        $where[] = ['c.village_id','=',$village_id];
        $where[] = ['b.status','=',0];
        $where[] = ['b.is_delete','=',0];
        $where[] = ['b.cat_id','>',0];
        $list= (new HouseVillageLabelCat())->getLabelData($where,'c.cat_id as id,c.cat_name as title,b.cat_id as pid,b.id as children_id,b.label_name as children_title','c.cat_id desc,b.id desc');
        if ($list && !$list->isEmpty()) {
            $list = $list->toArray();
            foreach ($list as &$v){
                $v['id']=$v['id'].'_'.$v['children_id'];
                $v['title']=$v['title'].'/'.$v['children_title'];
            }
        }
        return $list;
    }

    //写入绑定标签记录
    public function groupLabelRelation($village_id,$group_id,$label_all){
        $HouseAdminGroupLabel=new HouseAdminGroupLabelRelation();
        $this->AdminGroupLabelDel([
            ['village_id','=',$village_id],
            ['group_id','=',$group_id]
        ]);
        if(empty($label_all)){
            return true;
        }
        $data=[];
        foreach ($label_all as $v){
            $str=explode('_',$v);
            $data[]=[
                'village_id'=>$village_id,
                'group_id'=>$group_id,
                'cat_id'=>$str[0],
                'label_id'=>$str[1],
                'add_time'=>date('Y-m-d H:i:s',time())
            ];
        }
        return $HouseAdminGroupLabel->addAll($data);
    }

    //获取权限组标签
    public function getPowerLabel($village_id,$group_id){
        $list=(new HouseAdminGroupLabelRelation())->getGroupLabel([
            ['g.village_id','=',$village_id],
            ['g.group_id','=',$group_id],
            ['b.status','=',0],
            ['b.is_delete','=',0],
            ['c.status','=',1],
        ],'g.label_id desc','g.cat_id,g.label_id');
        $data=[];
        if ($list && !$list->isEmpty()) {
            $list = $list->toArray();
            foreach ($list as $v){
                $data[]=$v['cat_id'].'_'.$v['label_id'];
            }
        }
        return $data;
    }

    //删除权限分组标签
    public function AdminGroupLabelDel($where){
        return (new HouseAdminGroupLabelRelation())->delOne($where);
    }

}