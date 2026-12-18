<?php
/**
 * Created by PhpStorm.
 * 小区交易汇总
 * User: wanzy
 * DateTime: 2021/11/16 14:28
 */
namespace app\community\controller\village_api;

use app\community\controller\CommunityBaseController;
use app\community\model\service\HouseNewTransactionSummaryService;

class TransactionSummaryController extends CommunityBaseController{

    public function houseSummaryList() {
        $village_id = $this->adminUser['village_id'];
        $property_id =  $this->adminUser['property_id'];
        $login_role = $this->login_role;
        if (in_array($login_role,[3,4,8])) {
            //物业
            $village_id = 0;
        } else {
            //小区
//            $property_id = 0;
        }
        $page = $this->request->post('page',1);
        $limit = $this->request->post('limit',10);
        $vacancy = $this->request->post('vacancy');
        $date = $this->request->post('date');
        $name = $this->request->post('name','','trim');
        $phone = $this->request->post('phone','','trim');
        $houseNewTransactionSummaryService = new HouseNewTransactionSummaryService();
        $where = [];
        if (!empty($date)&&count($date)>0){
            if (!empty($date[0])){
                $where[] = ['pay_time','>=',strtotime($date[0].' 00:00:00')];
            }
            if (!empty($date[1])){
                $where[] = ['pay_time','<=',strtotime($date[1].' 23:59:59')];
            }
        }
        if (!empty($vacancy)&&!empty($vacancy[3])){
            $where[] = ['room_id','=',$vacancy[3]];
        }
        $param = [];
        if (!empty($name)){
            $param['name']=$name;
            $where[] = ['name','=',$name];
        }
        if (!empty($phone)){
            $param['phone']=$phone;
            $where[] = ['phone','=',$phone];
        }
        try{
            $list = $houseNewTransactionSummaryService->HouseFeeSummaryList($where,$village_id, $property_id,$page,$limit);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }
}