<?php
/**
 * 团购订单核销码
 * Author: 衡婷妹
 * Date Time: 2020/11/27 16:18
 */

namespace app\group\model\service\order;

use app\group\model\db\GroupPassRelation;

class GroupPassRelationService
{
    public $groupPassRelationModel = null;

    public function __construct()
    {
        $this->groupPassRelationModel = new GroupPassRelation();
    }

    /**
     * 获得核销码数量
     * @param int $orderId 订单id
     * @param int $status 状态
     * @return int
     */
    public function getPassNum($orderId,$status=0){
		$count = $this->getCount(array('order_id'=>$orderId,'status'=>$status));
		return $count;
	}

    /**
     * 修改核销码状态
     * @param int $orderId 订单id
     * @param int $status 状态
     * @param array $staffInfo 
     * @return bool
     */
	public function changeRefundStatus($orderId, $status=2, $staffInfo=array()){
        $where = [
            ['order_id', '=', $orderId],
            ['status', 'in', '0,3']
        ];
	    if ($staffInfo) {
            $staffInfo['status'] = $status;
            $this->updateThis($where, $staffInfo);
        } else {
            $this->updateThis($where, ['status'=>$status]);
        }
        return true;
	}

    /**
     * 添加一条记录
     * @param $data array 数据
     * @return array
     */
    public function add($data){
        $id = $this->groupPassRelationModel->insertGetId($data);
        if(!$id) {
            return false;
        }

        return $id;
    }

    /**
     *批量插入数据
     * @param $data array
     * @return array
     */
    public function addAll($data){
        if(empty($data)){
            return false;
        }

        try {
            // insertAll方法添加数据成功返回添加成功的条数
            $result = $this->groupPassRelationModel->insertAll($data);
        } catch (\Exception $e) {
            return false;
        }

        return $result;
    }

    /**
     * 更新数据
     * @param $data array
     * @return array
     */
    public function updateThis($where, $data){
        if(empty($data) || empty($where)){
            return false;
        }

        try {
            $result = $this->groupPassRelationModel->where($where)->update($data);
        } catch (\Exception $e) {
            return false;
        }

        return $result;
    }    
    
    /**
    *获取总数
    * @param $where array
    * @return array
    */
   public function getCount($where){
      
       $result = $this->groupPassRelationModel->getCount($where);
       if(empty($result)){
           return 0;
       }

       return $result;
   }

    /**
     *获取一条数据
     * @param $where array
     * @return array
     */
    public function getOne($where, $order = []){
        if(empty($where)){
            return false;
        }

        $result = $this->groupPassRelationModel->getOne($where, $order);
        if(empty($result)){
            return [];
        }

        return $result->toArray();
    }

    /**
     *获取多条数据
     * @param $where array
     * @return array
     */
    public function getSome($where, $field = true,$order=true,$page=0,$limit=0){
        try {
            $result = $this->groupPassRelationModel->getSome($where,$field ,$order,$page,$limit);
        } catch (\Exception $e) {
            return [];
        }

        return $result->toArray();
    }
}