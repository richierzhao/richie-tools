<?php


namespace app\community\controller\manage_api\v1;

use app\community\controller\manage_api\BaseController;
use app\community\model\service\HouseVillageUserService;
use app\community\model\service\HouseVillageVisitorService;
use app\community\model\service\HouseVillageService;

class VisitorController extends BaseController
{

    /**
     * 获取已通行和未通行访客列表
     * @author lijie
     * @date_time 2020/07/13
     * @return \json|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function visitorLists()
    {
        $village_id = $this->request->post('village_id','');
        $status = $this->request->post('status','');
        $page = $this->request->post('page',1);
        $limit = $this->request->post('limit',15);
        $con = $this->request->post('con','');
        if(empty($status) || !$village_id)
            return api_output_error(1001,'必传参数缺失');
        $field = 'id,visitor_name,visitor_phone,owner_name,owner_phone,owner_address,add_time,status,pass_time,visitor_type';
        $order = 'id DESC';
        $where[] = ['village_id','=',$village_id];
        if($status == 1)
            $where[] = ['status','=',0];
        else
            $where[] = ['status','in','1,2'];
        if(!empty($con))
            $where[] = ['visitor_phone|visitor_name','like','%'.$con.'%'];
        $house_village_visitor = new HouseVillageVisitorService();
        $data = $house_village_visitor->getVisitorLists($where,$field,$page,$limit,$order);
        return api_output(0,$data,'获取成功');
    }

    /**
     * 添加访客记录
     * @author lijie
     * @date_time 2020/07/13
     * @return \json
     */
    public function addVisitor()
    {
        $info = $this->getLoginInfo();
        $village_id = $this->login_info['village_id'];
        $post_params = $this->request->post();
        if(empty($post_params['visitor_name']) || empty($post_params['visitor_phone']) || empty($post_params['owner_phone']) || empty($post_params['visitor_type']) || empty($post_params['village_id']))
            return api_output_error(1001,'请将信息填写完整');
        $house_village = new HouseVillageUserService();
        //start
        $houseVillageService = new HouseVillageService();
        $address= '';
        if($post_params['village_id']){
            $village_id = $post_params['village_id'];
        }
        $where[] = ['village_id','=',$village_id];
        $where[] = ['type','in', [0,1,2,3]];
        $where[] = ['status','=',1];
        if(isset($post_params['uid'])){
            $data['owner_bind_id'] = $post_params['pigcms_id'];
            $where[] = ['owner_bind_id','=',$post_params['pigcms_id']];
        }else {
            $where[] = ['phone','=',$post_params['owner_phone']];
        }
        //end
        $field = 'village_id,name,uid,phone,address,single_id,floor_id,layer_id,vacancy_id';
        $village_info = $house_village->getHouseUserBindWhere($where, $field);
        if( empty($village_info)  || $post_params['village_id'] != $village_info['village_id'])
            return api_output_error(1001,'业主不存在，请重新填写业主手机号');
        if(empty($village_info['uid']))
            return api_output_error(1003,'未找到该业主');
        //start
        $data['single_id'] = isset($post_params['single_id'])?$post_params['single_id']:$village_info['single_id'];
        $data['floor_id'] = isset($post_params['floor_id'])?$post_params['floor_id']:$village_info['floor_id'];
        $data['layer_id'] = isset($post_params['layer_id'])?$post_params['layer_id']:$village_info['layer_id'];
        $data['vacancy_id'] = isset($post_params['vacancy_id'])?$post_params['vacancy_id']:$village_info['vacancy_id'];
        $address = $houseVillageService->getSingleFloorRoom($data['single_id'],$data['floor_id'],$data['layer_id'],$data['vacancy_id'],$post_params['village_id']);
        //end
        $data['village_id'] = $village_info['village_id'];
        $data['owner_uid'] = $village_info['uid'];
        $data['owner_name'] = $village_info['name'];
        $data['owner_address'] = $address?$address:$village_info['address'];
        $data['add_time'] = time();
        $data['visitor_name'] = $post_params['visitor_name'];
        $data['visitor_phone'] = $post_params['visitor_phone'];
        $data['owner_phone'] = $post_params['owner_phone'];
        $data['visitor_type'] = $post_params['visitor_type'];
        $data['remarks'] = $post_params['remarks'];
        $house_village_visitor = new HouseVillageVisitorService();
        $res = $house_village_visitor->addVisitor($data);
        if($res){
            return api_output(0,'','添加成功');
            //发送模板消息和短信
        }else{
            return api_output_error(1005,'服务异常');
        }
    }

    /**
     * 获取访客类型
     * @author lijie
     * @date_time 2020/7/20 14:55
     * @return \json
     */
    public function visitorType()
    {
        $data[0]['type'] = 1;
        $data[0]['name'] = '亲属';
        $data[1]['type'] = 2;
        $data[1]['name'] = '朋友';
        $data[2]['type'] = 3;
        $data[2]['name'] = '同事';
        $data[3]['type'] = 255;
        $data[3]['name'] = '其他';
        return api_output(0,$data,'获取成功');
    }

    /**
     * 确认通行
     * @author lijie
     * @date_time 2020/07/13
     * @return \json
     */
    public function confirmPass()
    {
        $id = $this->request->post('id',0);
        if(empty($id))
            return api_output_error(1001,'必传参数缺失');
        $where['id'] = $id;
        $save['status'] = 2;
        $save['pass_time'] = time();
        $house_village_visitor = new HouseVillageVisitorService();
        $res = $house_village_visitor->updateVisitorStatus($where,$save);
        if($res)
            return api_output(0,'','通行成功');
        else
            return api_output_error(1005,'服务异常');
    }

    /**
     * 获取访客和主人信息
     * @author lijie
     * @date_time 2020/09/02 9:47
     * @return \json
     */
    public function visitorInfo()
    {
        $visitor_id = $this->request->post('visitor_id',0);
        if(!$visitor_id)
            return api_output_error(1001,'缺少必传参数');
        $house_village_visitor = new HouseVillageVisitorService();
        $where['v.id'] = $visitor_id;
        $field = 'v.visitor_name,v.visitor_phone,v.owner_name,v.owner_phone,v.owner_address,hvb.type,v.add_time';
        $data = $house_village_visitor->getVisitorInfo($where,$field);
        return api_output(0,$data,'获取成功');
    }

    /**
     * 删除访客
     * @author lijie
     * @date_time 2020/11/16
     * @return \json
     * @throws \Exception
     */
    public function visitorDel()
    {
        $visitor_id = $this->request->post('id',0);
        if(!$visitor_id)
            return api_output_error(1001,'缺少必传参数');
        $house_village_visitor = new HouseVillageVisitorService();
        $res = $house_village_visitor->delVisitor(['id'=>$visitor_id]);
        return api_output(0,[],'删除成功');
    }

    /**
     * Notes: 获取楼栋
     * @return \json
     * @datetime: 2020/12/5 16:17
     */
    public function villageSingleList() {
        // 获取登录信息
//        $arr = $this->getLoginInfo();
//        if (isset($arr['status']) && $arr['status']!=1000) {
//            return api_output($arr['status'],[],$arr['msg']);
//        }
        $village_id = $this->request->param('village_id','','intval');
        if (empty($village_id)) {
            $village_id = $this->login_info['village_id'];
            if (empty($village_id)) {
                return api_output(1001,[],'缺少对应小区！');
            }
        }
        $service_house_village = new HouseVillageService();

        $phone = $this->request->param('owner_phone','','trim');
        if($phone) {
            $serviceHouseVillageUser = new HouseVillageUserService();
            $map[] = ['phone', '=', $phone];
            $map[] = ['status', '=', 1];
            $map[] = ['village_id', '=', $village_id];
            $map[] = ['type', 'in', [0,1,2,3]];
            $user_bind = $serviceHouseVillageUser->getLimitUserList($map, 0, 'single_id');
            if (empty($user_bind)) {
                return api_output(1001, [], '该用户不存在！');
            }
            $single_arr = [];
            foreach ($user_bind as $k => $value) {
                $single_arr[] = $value['single_id'];
            }
            $where[] = ['id','in',$single_arr];
        }

        $where[] = ['village_id', '=', $village_id];
        $where[] = ['status', '=', 1];

        $list = $service_house_village->getSingleList($where,true,'sort desc, id asc');
        $dataList = [];
        foreach($list as $k=>$v){
            $item = [];
            $item['village_id'] = $v['village_id'];
            $item['single_name'] = $v['single_name'];
            $item['single_id'] = $v['id'];
            $dataList[] = $item;
        }
        $arr['list'] = $dataList;
        return api_output(0,$arr);
    }

    /**
     * Notes: 获取单元
     * @return \json
     * @datetime: 2020/12/5 16:17
     */
    public function villageFloorList() {
        // 获取登录信息
//        $arr = $this->getLoginInfo();
//        if (isset($arr['status']) && $arr['status']!=1000) {
//            return api_output($arr['status'],[],$arr['msg']);
//        }
        $village_id = $this->request->param('village_id','','intval');
        if (empty($village_id)) {
            $village_id = $this->login_info['village_id'];
            if (empty($village_id)) {
                return api_output(1001,[],'缺少对应小区！');
            }
        }
        $single_id = $this->request->param('single_id','','intval');
        if (empty($single_id)) {
            return api_output(1001,[],'缺少对应楼栋！');
        }
        $service_house_village = new HouseVillageService();

        $phone = $this->request->param('owner_phone','','trim');
        if($phone) {
            $serviceHouseVillageUser = new HouseVillageUserService();
            $map[] = ['phone', '=', $phone];
            $map[] = ['status', '=', 1];
            $map[] = ['village_id', '=', $village_id];
            $map[] = ['type', 'in', [0,1,2,3]];
            $map[] = ['single_id','=',$single_id];
//            $map[] = ['floor_id','>',0];
//            $map[] = ['layer_id','>',0];
//            $map[] = ['vacancy_id','>',0];
            $user_bind = $serviceHouseVillageUser->getLimitUserList($map, 0, 'floor_id');
            if (empty($user_bind)) {
                return api_output(1001, [], '该用户不存在！');
            }
            $floor_arr = [];
            foreach ($user_bind as $k => $value) {
                $floor_arr[] = $value['floor_id'];
            }
            $where[] = ['floor_id','in',$floor_arr];
        }

        $where[] = ['village_id', '=', $village_id];
        $where[] = ['single_id', '=', $single_id];
        $where[] = ['status', '=', 1];

        $list = $service_house_village->getFloorList($where,true,'sort desc, floor_id asc');
        $dataList = [];
        foreach($list as $k=>$v){
            $item = [];
            $item['village_id'] = $v['village_id'];
            $item['floor_id'] = $v['floor_id'];
            $item['floor_name'] = $v['floor_name'];
            $item['floor_layer'] = $v['floor_layer'];
            $dataList[] = $item;
        }
        $arr['list'] = $dataList;
        $app_type = $this->request->param('app_type','','trim');
        if ($app_type=='android' && !$dataList) {
            return api_output(1001,[],'该楼栋下没有单元，请联系物业添加或选择其他楼栋！');
        }
        return api_output(0,$arr);
    }

    /**
     * Notes: 获取楼层
     * @return \json
     * @datetime: 2020/12/5 16:16
     */
    public function villageLayerList() {
        // 获取登录信息
//        $arr = $this->getLoginInfo();
//        if (isset($arr['status']) && $arr['status']!=1000) {
//            return api_output($arr['status'],[],$arr['msg']);
//        }
        $village_id = $this->request->param('village_id','','intval');
        if (empty($village_id)) {
            $village_id = $this->login_info['village_id'];
            if (empty($village_id)) {
                return api_output(1001,[],'缺少对应小区！');
            }
        }
        $floor_id = $this->request->param('floor_id','','intval');
        if (empty($floor_id)) {
            return api_output(1001,[],'缺少对应单元！');
        }
        $service_house_village = new HouseVillageService();

        $phone = $this->request->param('owner_phone','','trim');
        if($phone) {
            $serviceHouseVillageUser = new HouseVillageUserService();
            $map[] = ['phone', '=', $phone];
            $map[] = ['status', '=', 1];
            $map[] = ['village_id', '=', $village_id];
            $map[] = ['type', 'in', [0,1,2,3]];
//            $map[] = ['single_id','>',0];
            $map[] = ['floor_id','=',$floor_id];
//            $map[] = ['layer_id','>',0];
//            $map[] = ['vacancy_id','>',0];
            $user_bind = $serviceHouseVillageUser->getLimitUserList($map, 0, 'layer_id');
            if (empty($user_bind)) {
                return api_output(1001, [], '该用户不存在！');
            }
            $layer_arr = [];
            foreach ($user_bind as $k => $value) {
                $layer_arr[] = $value['layer_id'];
            }
            $where[] = ['id','in',$layer_arr];
        }

        $where[] = ['village_id', '=', $village_id];
        $where[] = ['floor_id', '=', $floor_id];
//        $where[] = ['status', '=', 1];

        $list = $service_house_village->getHouseVillageLayerList($where,true,'sort desc, floor_id asc');
        $dataList = [];
        foreach($list as $k=>$v){
            $item = [];
            $item['layer_id'] = $v['id'];
            $item['single_id'] = $v['single_id'];
            $item['floor_id'] = $v['floor_id'];
            $item['village_id'] = $v['village_id'];
            $item['layer'] = $v['layer_name'];
            $dataList[] = $item;
        }
        $arr['list'] = $dataList;
        $app_type = $this->request->param('app_type','','trim');
        if ($app_type=='android' && !$dataList) {
            return api_output(1001,[],'该单元下没有楼层，请联系物业添加或选择其他单元！');
        }
        return api_output(0,$arr);
    }

    /**
     * Notes: 获取房间
     * @return \json
     * @datetime: 2020/12/5 16:16
     */
    public function villageRoomList() {
        // 获取登录信息
//        $arr = $this->getLoginInfo();
//        if (isset($arr['status']) && $arr['status']!=1000) {
//            return api_output($arr['status'],[],$arr['msg']);
//        }
        $village_id = $this->request->param('village_id','','intval');
        if (empty($village_id)) {
            $village_id = $this->login_info['village_id'];
            if (empty($village_id)) {
                return api_output(1001,[],'缺少对应小区！');
            }
        }
        $layer_id= $this->request->param('layer_id','','intval');
        if (empty($layer_id)) {
            return api_output(1001,[],'缺少对应楼层！');
        }
        $service_house_village = new HouseVillageService();

        $phone = $this->request->param('owner_phone','');
        if($phone) {
            $serviceHouseVillageUser = new HouseVillageUserService();
            $map[] = ['phone', '=', $phone];
            $map[] = ['status', '=', 1];
            $map[] = ['village_id', '=', $village_id];
            $map[] = ['type', 'in', [0,1,2,3]];
//            $map[] = ['single_id','>',0];
//            $map[] = ['floor_id','>',0];
            $map[] = ['layer_id','=',$layer_id];
//            $map[] = ['vacancy_id','>',0];
            $user_bind = $serviceHouseVillageUser->getLimitUserList($map, 0, 'vacancy_id');
            if (empty($user_bind)) {
                return api_output(1001, [], '该用户不存在！');
            }
            $vacancy_arr = [];
            foreach ($user_bind as $k => $value) {
                $vacancy_arr[] = $value['vacancy_id'];
            }
            $where[] = ['pigcms_id','in',$vacancy_arr];
        }

        $where[] = ['village_id', '=', $village_id];
        $where[] = ['layer_id', '=', $layer_id];
        $where[] = ['is_del', '=', 0];
        $list = $service_house_village->getUserVacancyList($where,true,'sort desc, floor_id asc');
        $dataList = [];
        foreach($list as $k=>$v){
            $item = [];
            $item['pigcms_id'] = $v['pigcms_id'];
            $item['room_id'] = $v['pigcms_id'];
            $item['floor_id'] = $v['floor_id'];
            $item['village_id'] = $v['village_id'];
            $item['layer'] = $v['layer'];
            $item['room'] = $v['room'];
            $dataList[] = $item;
        }
        $arr['list'] = $dataList;
        $app_type = $this->request->param('app_type','','trim');
        if ($app_type=='android' && !$dataList) {
            return api_output(1001,[],'该楼层下没有房屋，请联系物业添加或选择其他房屋！');
        }
        return api_output(0,$arr);
    }
    /**
     * Notes:根据业主地址获取业主信息
     * @return \json
     * @author: weili
     * @datetime: 2020/12/5 17:09
     */
    public function getUserInfo(){
//        $arr = $this->getLoginInfo();
//        if (isset($arr['status']) && $arr['status']!=1000) {
//            return api_output($arr['status'],[],$arr['msg']);
//        }
        $village_id = $this->request->param('village_id','','intval');
        if (empty($village_id)) {
            $village_id = $this->login_info['village_id'];
            if (empty($village_id)) {
                return api_output(1001,[],'缺少对应小区！');
            }
        }
        $type = $this->request->param('type','','int');
        $phone = $this->request->param('owner_phone','','trim');
        $where[] = ['village_id','=',$village_id];
        $where[] = ['type','in', [0,1,2,3]];
        $where[] = ['status','=',1];
        if($type == 1) {
//            $single_id = $this->request->param('single_id', '', 'int');
//            $floor_id = $this->request->param('floor_id', '', 'int');
//            $layer_id = $this->request->param('layer_id', '', 'int');
            $vacancy_id = $this->request->param('vacancy_id', '', 'int');
//            if (!$single_id || !$floor_id || !$layer_id || !$vacancy_id) {
            if(!$vacancy_id) {
                return api_output(1001, [], '地址传参异常！');
            }
//            $where[] = ['single_id','=',$single_id];
//            $where[] = ['floor_id','=',$floor_id];
//            $where[] = ['layer_id','=',$layer_id];
            $where[] = ['vacancy_id','=',$vacancy_id];
        }else{
            if(!$phone){
                return api_output(1001, [], '请传有效手机号！');
            }
            $where[] = ['phone','=',$phone];
//            $where[] = ['single_id','>',0];
//            $where[] = ['floor_id','>',0];
//            $where[] = ['layer_id','>',0];
//            $where[] = ['vacancy_id','>',0];
        }
        $serviceHouseVillageUser = new HouseVillageUserService();
        $serviceHouseVillage = new HouseVillageService();
        $user_bind =$serviceHouseVillageUser->getUserInfos($where,'pigcms_id,uid,name,phone,single_id,floor_id,layer_id,vacancy_id');
        if($user_bind){
            $user_bind['address'] = $serviceHouseVillage->getSingleFloorRoom($user_bind['single_id'],$user_bind['floor_id'],$user_bind['layer_id'],$user_bind['vacancy_id'],$village_id);
        }
        $data['user_bind'] = $user_bind;
        $app_type = $this->request->param('app_type','','trim');
        if ($app_type=='android' && !$user_bind) {
            return api_output(1001,[],'无住户信息！');
        }elseif(!$user_bind){
            return api_output(1001,[],'无住户信息！');
        }
        return api_output(0,$data);

    }
}