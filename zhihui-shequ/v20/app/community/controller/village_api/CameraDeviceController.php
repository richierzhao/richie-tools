<?php


namespace app\community\controller\village_api;


use app\community\controller\CommunityBaseController;
use app\community\model\service\HouseFaceDeviceService;
use app\community\model\service\HouseVillageService;
use app\community\model\service\iSecureCameraService;

class CameraDeviceController extends CommunityBaseController
{
    /**
     * 视频监控列表
     * @author lijie
     * @date_time 2022/01/12
     * @return \json
     */
    public function getCameraList()
    {
        $village_id = $this->adminUser['village_id'];
        $service_house_face_device = new HouseFaceDeviceService();
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $page = $this->request->post('page',1);
        $limit = $this->request->post('limit',15);
        $device_type = $this->request->post('device_type',0);
        $is_online = $this->request->post('is_online',0);
        $camera_sn = $this->request->post('camera_sn','');
        $camera_name = $this->request->post('camera_name','');
        if($device_type) {
            $where['device_type'] = $device_type;
        }
        $whereRaw = '';
        if($camera_name) {
            $whereRaw ='camera_name like "%'.$camera_name.'%"';
        }
        if($camera_sn) {
            if ($whereRaw) {
                $whereRaw .= ' AND camera_sn like "%'.$camera_sn.'%"';
            } else {
                $whereRaw = 'camera_sn like "%'.$camera_sn.'%"';
            }
        }
        if ($is_online&&$is_online==1) {
            $where['camera_status'] = 0;
        } elseif ($is_online&&$is_online==2) {
            $where['camera_status'] = 1;
        } else {
            $where['camera_status'] = [0,1];
        }
        $where['village_id'] = $village_id;
        $where['device_brand'] = 'iSecureCenter';
        $field = true;
        $order = 'camera_id DESC';
        try{
            $data = $service_house_face_device->getCameraList($where,$field,$page,$limit,$order,$whereRaw);
            $count = $service_house_face_device->getCameraCount($where,$whereRaw);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['list'] = $data;
        $res['count'] = $count;
        $res['total_limit'] = 15;
        return api_output(0,$res);
    }

    public function videoV2CamerasPreviewURLs() {
        $village_id = $this->adminUser['village_id'];
        $service_house_face_device = new HouseFaceDeviceService();
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $camera_id = $this->request->post('camera_id',0);
        if(!$camera_id){
            return api_output_error(1001,'缺少必传参数');
        }
        try{
            $data = $service_house_face_device->videoV2CamerasPreviewURLs($camera_id,$village_id);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 删除视频监控
     * @author lijie
     * @date_time 2022/01/12
     * @return \json
     */
    public function delCamera()
    {
        $camera_id = $this->request->post('camera_id',0);
        if(!$camera_id){
            return api_output_error(1001,'缺少必传参数');
        }
        $service_house_face_device = new HouseFaceDeviceService();
        $where['camera_id'] = $camera_id;
        try{
            $res = $service_house_face_device->saveCamera(['camera_id'=>$camera_id],['camera_status'=>4]);
        }catch (\ Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        if($res)
            return api_output(0,'');
        return api_output_error(1001,'服务异常');
    }

    /**
     * 预览视频监控
     * @author lijie
     * @date_time 2022/01/12
     * @return \json
     */
    public function previewURLs()
    {
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $camera_id = $this->request->post('camera_id',0);
        if(!$village_id || !$camera_id){
            return api_output_error(1001,'缺少必传参数');
        }
        $service_house_face_device = new HouseFaceDeviceService();
        $service_i_secure_camera = new iSecureCameraService();
        $where['camera_id'] = $camera_id;
        $field = 'camera_sn';
        try{
            $camera_info = $service_house_face_device->getCameraInfo(['camera_id'=>$camera_id],$field);
            if(empty($camera_info)){
                return api_output_error(1001,'参数错误');
            }
            $data = $service_i_secure_camera->previewURLs($camera_info['camera_sn']);
            if(!$data){
                return api_output_error(1001,'视频获取异常');
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 回放视频监控
     * @author lijie
     * @date_time 2022/01/12
     * @return \json
     */
    public function playbackURLs()
    {
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $village_id = $this->request->post('village_id',0);
        $camera_id = $this->request->post('camera_id',0);
        $start_time = '';
        $end_time = '';
        if(!$village_id || !$camera_id){
            return api_output_error(1001,'缺少必传参数');
        }
        $service_house_face_device = new HouseFaceDeviceService();
        $service_i_secure_camera = new iSecureCameraService();
        $where['camera_id'] = $camera_id;
        $field = 'camera_sn';
        try{
            $camera_info = $service_house_face_device->getCameraInfo(['camera_id'=>$camera_id],$field);
            if(empty($camera_info)){
                return api_output_error(1001,'参数错误');
            }
            $data = $service_i_secure_camera->playbackURLs($camera_info['camera_sn'],$start_time,$end_time);
            if(!$data){
                return api_output_error(1001,'视频获取异常');
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 设备品牌
     * @author lijie
     * @date_time 2022/01/13
     * @return \json
     */
    public function getBrandList()
    {
        $service_house_face_device = new HouseFaceDeviceService();
        try{
            $data = $service_house_face_device->getBrandList();
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 设备类型
     * @return \json
     */
    public function getDeviceTypeList()
    {
        $service_house_face_device = new HouseFaceDeviceService();
        try{
            $data = $service_house_face_device->getDeviceTypeList();
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 添加/编辑视频监控
     * @author lijie
     * @date_time 2022/01/13
     * @return \json
     */
    public function addCameraDevice()
    {
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $camera_name = $this->request->post('camera_name',0);
        $camera_sn = $this->request->post('camera_sn',0);
        $open_time = $this->request->post('open_time','');
        $floor_id = $this->request->post('floor_id',0);
        $public_area_id = $this->request->post('public_area_id',0);
        $is_support_look = $this->request->post('is_support_look',0);
        $brand_id = $this->request->post('brand_id',0);
        $product_model = $this->request->post('product_model','');
        $device_type = $this->request->post('device_type',1);
        $param = $this->request->post('param','');
        $remark = $this->request->post('remark','');
        $camera_id = $this->request->post('camera_id',0);
        if(empty($camera_sn) || empty($camera_name) || !$device_type || !$brand_id){
            return api_output_error(1001,'缺少必传参数');
        }
        $service_house_face_device = new HouseFaceDeviceService();
        $brand_name = $service_house_face_device->getBrandName($brand_id);
        $paramPosts['brand_id'] = $brand_id;
        $paramPosts['village_id'] = $village_id;
        $paramPosts['camera_name'] = $camera_name;
        $paramPosts['camera_sn'] = $camera_sn;
        $paramPosts['camera_status'] = 0;
        $paramPosts['add_time'] = time();
        $paramPosts['last_time'] = time();
        $paramPosts['open_time'] = !empty($open_time)?strtotime($open_time):0;
        $paramPosts['public_area_id'] = !$public_area_id?$public_area_id:0;
        $paramPosts['floor_id'] = !$floor_id?$floor_id:0;
        $paramPosts['is_support_look'] = $is_support_look;
        $paramPosts['brand_name'] = $brand_name;
        $paramPosts['product_model'] = $product_model;
        $paramPosts['device_type'] = $device_type;
        $paramPosts['param'] = !empty($param)?$param:'';
        $paramPosts['remark'] = !empty($remark)?$remark:'';
        try{
            if($camera_id){
                unset($paramPosts['add_time']);
                $res = $service_house_face_device->saveCamera(['camera_id'=>$camera_id],$paramPosts);
            }else{
                $res = $service_house_face_device->addCamera($paramPosts);
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        if($res)
            return api_output(0,[]);
        return api_output_error(1001,'服务异常');
    }

    /**
     * 视频监控详情
     * @author lijie
     * @date_time 2022/01/13
     * @return \json
     */
    public function getCameraInfo()
    {
        $camera_id = $this->request->post('camera_id',0);
        $service_house_face_device = new HouseFaceDeviceService();
        try{
            $data = $service_house_face_device->getCameraInfo(['camera_id'=>$camera_id]);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 查询公共区域和楼栋列表
     * @return \json
     */
    public function getHousePosition()
    {
        $village_id = 50;
        if(!$village_id) {
            return api_output_error(1001,'必传参数缺失');
        }
        // 查询楼栋
        $village_service = new HouseVillageService();
        try {
            $list = $village_service->getHousePosition($village_id);
        } catch (\Exception $e) {
            return api_output_error(1003, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 视频权限申请列表
     * @author lijie
     * @date_time 2022/01/14
     * @return \json
     */
    public function getReplyList()
    {
        $village_id = $this->adminUser['village_id'];
        $service_house_face_device = new HouseFaceDeviceService();
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $page = $this->request->post('page',1);
        $limit = $this->request->post('limit',15);
        $date = $this->request->post('date');
        $start_time = $this->request->post('start_time',0);
        $end_time = $this->request->post('end_time',0);
        $camera_sn = $this->request->post('camera_sn','');
        $camera_name = $this->request->post('camera_name','');
        if ($date&&isset($date[0])&&$date[0]&&isset($date[1])&&$date[1]) {
            $start_time = strtotime($date[0]);
            $end_time = strtotime($date[1] . ' 23:59:59');
        }
        $reply_status = $this->request->post('reply_status','');
        $name = $this->request->post('name','');
        $phone = $this->request->post('phone','');
        if($reply_status){
            $where[] = ['reply_status','=',$reply_status];
        }
        if($name) {
            $where[] = ['name','=',$name];
        }
        if($phone) {
            $where[] = ['phone','=',$phone];
        }
        if($start_time) {
            $where[] = ['start_time','>=',$start_time];
        }
        if($end_time) {
            $where[] = ['end_time','<=',$end_time];
        }
        $where[] = ['village_id','=',$village_id];
        $field = true;
        $order = 'id DESC';
        $param = [
            'camera_sn' => $camera_sn,
            'camera_name' => $camera_name,
        ];
        try{
            $data = $service_house_face_device->getCameraReplyList($where,$field,$page,$limit,$order,$param);
            $count = $service_house_face_device->getCameraReplyCount($where);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['list'] = $data;
        $res['count'] = $count;
        $res['total_limit'] = 15;
        return api_output(0,$res);
    }


    /**
     * 视频权限申请列表
     * @author lijie
     * @date_time 2022/01/14
     * @return \json
     */
    public function getReplyInfo()
    {
        $village_id = $this->adminUser['village_id'];
        $service_house_face_device = new HouseFaceDeviceService();
        $id = $this->request->post('id',0);
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $where[] = ['village_id','=',$village_id];
        $where[] = ['id','=',$id];
        $field = true;
        try{
            $data = $service_house_face_device->getCameraReplyDetail($where,$field);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['info'] = $data;
        return api_output(0,$res);
    }


    /**
     * 视频权限申请列表
     * @author lijie
     * @date_time 2022/01/14
     * @return \json
     */
    public function checkReplyInfo()
    {
        $village_id = $this->adminUser['village_id'];
        $service_house_face_device = new HouseFaceDeviceService();
        $id = $this->request->post('id',0);
        $reply_status = $this->request->post('reply_status',0);
        $reason = $this->request->post('reason');
        $reason = trim($reason);
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        if (!$reply_status){
            return api_output(1002, [], '缺少审核状态！');
        }
        if($reply_status==3&&empty($reason)) {
            return api_output(1002, [], '审核拒绝请填写理由！');
        }
        $where[] = ['village_id','=',$village_id];
        $where[] = ['id','=',$id];
        $param = [
            'reply_status' => $reply_status,
            'reason' => $reason?$reason:'',
            'reply_time' => time(),
        ];
        try{
            $data = $service_house_face_device->saveCameraReply($where,$param);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['info'] = $data;
        return api_output(0,$res);
    }
}