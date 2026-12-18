<?php

/**
 * 渠道二维码
 */

namespace app\common\model\service\weixin;
use app\common\model\db\ChanelMsgList;
class ChanelMsgListService
{

    public $chanelMsgListModel = null;
    public function __construct()
    {
        $this->chanelMsgListModel = new ChanelMsgList();
    }

    /**
     * 添加一条记录
     * @param $data array 数据
     * @return array
     */
    public function add($data){
        $id = $this->chanelMsgListModel->insertGetId($data);
        if(!$id) {
            return false;
        }

        return $id;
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
            $result = $this->chanelMsgListModel->updateThis($where, $data);
        } catch (\Exception $e) {
            return false;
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
            return [];
        }

        $result = $this->chanelMsgListModel->getOne($where, $order);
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
    public function getSome($where = [], $field = true,$order=true,$page=0,$limit=0){
        $result = $this->chanelMsgListModel->getSome($where, $field, $order, $page, $limit);
        return $result->toArray();
    }

    /**
     * 根据条件返回
     * @param $where array 条件
     * @return array
     */
    public function getCount($where){
        $count = $this->chanelMsgListModel->getCount($where);
        if(!$count) {
            return 0;
        }
        return $count;
    }
}
