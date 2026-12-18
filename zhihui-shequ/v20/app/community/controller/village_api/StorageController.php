<?php
/**
 * @author : liukezhu
 * @date : 2021/11/18
 */
namespace app\community\controller\village_api;

use app\community\controller\CommunityBaseController;
use app\community\model\service\StorageService;

class StorageController extends CommunityBaseController{

    /**
     * 用户列表
     * @author: liukezhu
     * @date : 2021/11/18
     * @return \json
     */
    public function getUserList(){
        $page = $this->request->param('page',0,'int');
        $name= $this->request->param('name','','trim');
        $phone= $this->request->param('phone','','trim');
        $property_id =  $this->adminUser['property_id'];
        try{
            $where[]=['ub.village_id','=',$this->adminUser['village_id']];
            $where[]=['ub.uid','>',0];
            $where[]=['ub.type', 'in', '0,3'];
            $where[]=['ub.status', '=', 1];
            $where[]=['ub.vacancy_id','>',0];
            if(!empty($name)){
                $where[] = ['ub.name', 'like', '%'.$name.'%'];
            }
            if(!empty($phone)){
                $where[] = ['ub.phone', 'like', '%'.$phone.'%'];
            }
            $field='ub.pigcms_id,ub.uid,ub.name,ub.phone,u.now_money,(SELECT count(distinct b.vacancy_id )  FROM pigcms_house_village_user_bind AS b  WHERE b.uid = ub.uid AND b.village_id = ub.village_id AND b.STATUS = 1 AND b.vacancy_id > 0 AND b.uid > 0 AND b.type IN ( 0, 1, 2, 3 ) ) as room_num,	(
	SELECT
		count(p.position_id) 
	FROM
		pigcms_house_village_bind_position AS bp 
	RIGHT JOIN pigcms_house_village_parking_position as p on p.position_id = bp.position_id
	WHERE
		bp.village_id = ub.village_id 
		AND bp.user_id IN ( group_concat( ub.pigcms_id ) ) 
	) AS position_num';
            $order='ub.pigcms_id desc';
            $list = (new StorageService())->getUserList($where,$field,$order,$page,10);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     *获取用户余额
     * @author: liukezhu
     * @date : 2021/11/19
     * @return \json
     */
    public function getUserBalance(){
        $pigcms_id = $this->request->param('pigcms_id','','intval');
        if (empty($pigcms_id)){
            return api_output(1001,[],'缺少必要参数');
        }
        try{
            $where[]=['hvb.pigcms_id', '=',$pigcms_id];
            $where[]=['hvb.village_id','=',$this->adminUser['village_id']];
            $where[]=['hvb.status', '=', 1];
            $field='pigcms_id,u.now_money';
            $list = (new StorageService())->getUser($where,$field);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$list){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$list);
        }
    }

    /**
     * 用户余额变更
     * @author: liukezhu
     * @date : 2021/11/19
     * @return \json
     */
    public function userBalanceChange(){
        $pigcms_id = $this->request->param('pigcms_id',0,'intval');
        $status = $this->request->param('status',0,'intval');
        $price = $this->request->param('price','','trim');
        $remarks = $this->request->param('remarks','','trim');
        if (!$pigcms_id){
            return api_output(1001,[],'缺少必要参数');
        }
        if(empty($status)){
            return api_output(1001,[],'请选择状态');
        }
        if(empty($price) || !is_numeric($price)){
            return api_output(1001,[],'请输入缴费金额');
        }
        if(empty($remarks)){
            return api_output(1001,[],'请输入备注');
        }
        try{
            $system_remarks=(new StorageService())->getRoleData($this->_uid,$this->login_role,$this->adminUser);
            $id = (new StorageService())->userBalanceChange($pigcms_id,$status,$price,$system_remarks['remarks'],$remarks);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id['error']){
            return api_output_error(1001,$id['msg']);
        }else{
            return api_output(0,$id['msg']);
        }
    }

    /**
     * 余额记录
     * @author: liukezhu
     * @date : 2021/11/22
     * @return \json
     */
    public function getUserBalanceRecord(){
        $page = $this->request->param('page',0,'int');
        $uid = $this->request->param('uid','','intval');
        if (empty($uid)){
            return api_output(1001,[],'缺少必要参数');
        }
        try{
            $where[]=['village_id','=',$this->adminUser['village_id']];
            $where[]=['uid', '=',$uid];
            $where[]=['ask','in',[20,21]];
            $field='order_no,money,type,time as add_time,desc,current_money,after_price';
            $list = (new StorageService())->getUerBalanceRecord($where,$field,$page,10);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$list){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$list);
        }
    }

    /**
     *消费记录
     * @author: liukezhu
     * @date : 2021/11/22
     * @return \json
     */
    public function getUserOrderRecord(){
        $page = $this->request->param('page',0,'int');
        $uid = $this->request->param('uid','','intval');
        if (empty($uid)){
            return api_output(1001,[],'缺少必要参数');
        }
        try{
            $list = (new StorageService())->getOrderRecord($this->adminUser['village_id'],$uid,$page,10);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$list){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$list);
        }
    }

    /**
     * 一键催缴
     * @author: liukezhu
     * @date : 2021/11/22
     * @return \json
     */
    public function sendMessage(){
        $order_id = $this->request->param('order_id',0,'int');
        if (empty($order_id)){
            return api_output(1001,[],'缺少必要参数');
        }
        try{
            $list = (new StorageService())->sendMessage($this->adminUser['village_id'],$order_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$list){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$list);
        }
    }

}