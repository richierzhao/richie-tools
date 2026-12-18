<?php
/**
 * 商户
 * Created by PhpStorm.
 * User: chenxiang
 * Date: 2020/6/1 18:18
 */

namespace app\common\model\service;

use app\common\model\db\Merchant;
use app\recruit\model\db\NewRecruitCompany;
use app\recruit\model\db\NewRecruitJob;

class MerchantService
{
    public $merchantObj = null;
    public function __construct()
    {
        $this->merchantObj = new Merchant();
    }

    /**
     * 根据商户id 获取商户信息
     * User: chenxiang
     * Date: 2020/6/1 18:29
     * @param $mer_id
     * @return array|bool|\think\Model
     */
    public function getInfo($mer_id) {
        if(empty($mer_id)){
            return [];
        }
        $result = $this->merchantObj->getInfo($mer_id);
        return $result;
    }

    public function getMerBySearchName($keyword, $limit = 0)
    {
        if (empty($keyword)) {
            return [];
        }
        $where = [['status', '=', 1]];
        $where[] = ['name', 'like', '%' . $keyword . '%'];
        if ($limit > 0) {
            $mer = $this->merchantObj->field('mer_id,name')->where($where)->limit($limit)->select()->toArray();
        } else {
            $mer = $this->merchantObj->field('mer_id,name')->where($where)->select()->toArray();
        }
        return $mer;
    }

    /**
     * @param $where
     * @param $field
     * @param $order
     * @param $page
     * @param $pageSize
     * @return mixed
     * 商家列表
     */
    public function getSome($where,$field,$order,$page,$pageSize){
        $assign['list']=$this->merchantObj->getSome($where,$field,$order,($page-1)*$pageSize,$pageSize)->toArray();
        $assign['count']=$this->merchantObj->getCount($where);
        return $assign;
    }

    /**
     * @param $where
     * @param $field
     * @param $order
     * @param $page
     * @param $pageSize
     * @return mixed
     * 商家列表
     */
    public function getSome1($where,$field,$order,$page,$pageSize){
        $assign['list']=(new NewRecruitCompany())->getCompanyByMer($where,$field,$order,($page-1)*$pageSize,$pageSize)->toArray();
        foreach ($assign['list'] as $k=>$v){
            $assign['list'][$k]['recruit_publish_nums']=(new NewRecruitJob())->getCount(['mer_id'=>$v['mer_id'],'is_del'=>0,'status'=>1]);
       }
        $assign['count']=(new NewRecruitCompany())->getCompanyByMerCount($where);
        return $assign;
    }
    /**
     * @param $where
     * @param $data
     * @return mixed
     * 更新
     */
    public function updateThis($data){
        $where=[['mer_id','=',$data['mer_id']]];
        $data1=array();
        if($data['recruit_sort']!=""){
            $data1['recruit_sort']=$data['recruit_sort'];
        }
        if($data['recruit_status']!=""){
            $data1['recruit_status']=$data['recruit_status'];
        }
        $ret=$this->merchantObj->updateThis($where,$data1);
        if($ret!==false){
            if($data['recruit_status'] == 0){
                // 拉黑
                (new NewRecruitJob())->where(['mer_id'=>$data['mer_id'],'is_del'=>0])->update(['is_del'=>1]);
            }elseif($data['recruit_status'] == 1){
                // 取消拉黑
                (new NewRecruitJob())->where(['mer_id'=>$data['mer_id'],'is_del'=>1])->update(['is_del'=>0]);
            }
            return true;
        }else{
            return false;
        }
    }
}