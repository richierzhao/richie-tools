<?php
/**
 * 智慧二维码相关
 * @author weili
 */

namespace app\community\controller\manage_api\v1;
use app\community\model\service\HouseVillageService;
use think\Image;

use app\community\controller\manage_api\BaseController;
use app\community\model\service\SmartQrCodeService;
class SmartQrCodeController extends BaseController
{
    /**
     * Notes:任务列表
     * @return \json
     * @author: weili
     * @datetime: 2020/11/4 17:50
     */
    public function myTaskList()
    {
        $info = $this->getLoginInfo();
      //   print_r($info);die;
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
//        $week = array('周一','周二','周三','周四','周五','周六','周日');
        $page = $this->request->param('page',1,'intval');
        $village_id = $this->request->param('village_id', '','intval');
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
           //  $village_ids=$serviceHouseVillage->getVillageIds(['area_id'=>$info['user']['area_id'],'area_type'=>$info['user']['area_type']],'area_id','street_id');
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
          //   print_r($worker_village);die;
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
        }else{
            $phone = $info['user']['login_phone'];

        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $dataList =  $serviceSmartQrCode->myTask($village_id,$wid,$phone,$page);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$dataList);
    }
    /**
     * Notes:任务详情列表==>地图显示点
     * @return \json
     * @author: weili
     * @datetime: 2020/11/4 17:50
     */
    public function taskQrCodeList()
    {
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
       //  $phone = $info['user']['login_phone'];
        $cate_id = $this->request->param('cate_id','','intval');
        if(empty($cate_id)){
            return api_output_error(1001,'任务ID不存在');
        }
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            //  $village_ids=$serviceHouseVillage->getVillageIds(['area_id'=>$info['user']['area_id'],'area_type'=>$info['user']['area_type']],'area_id','street_id');
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            //   print_r($worker_village);die;
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
        }else{
            $phone = $info['user']['login_phone'];
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');

        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $data =  $serviceSmartQrCode->taskQrCode($village_id,$wid,$phone,$cate_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }
    /**
     * Notes:设备详情
     * @return \json
     * @author: weili
     * @datetime: 2020/11/3 18:09
     */
    public function equipmentInfo()
    {
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
       //  $phone = $info['user']['login_phone'];
        $map_type = $this->request->param('map_type',0,'intval');//是否从地图进

       //  $village_id = $this->request->param('village_id', '','intval');
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            //  $village_ids=$serviceHouseVillage->getVillageIds(['area_id'=>$info['user']['area_id'],'area_type'=>$info['user']['area_type']],'area_id','street_id');
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            //   print_r($worker_village);die;
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
        }else{
            $phone = $info['user']['login_phone'];
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');

        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $qrcode_id = $this->request->param('qrcode_id','','intval');
        if(empty($qrcode_id)){
            return api_output_error(1001,'二维码ID不存在');
        }
        $lat = $this->request->param('lat',0);
        $lng = $this->request->param('lng',0);
        if(empty($lat) || empty($lng)){
            return api_output_error(1001,'定位失败');
        }
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $data =  $serviceSmartQrCode->equipment($qrcode_id,$village_id,$wid,$phone,$lat,$lng,$map_type);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }
    /**
     * Notes:记录详情==>页面==>数据添加
     * @return \json
     * @author: weili
     * @datetime: 2020/11/3 18:09
     */
    public function addRecordInfo()
    {
        $qrcode_id = $this->request->param('qrcode_id','','intval');
        if(empty($qrcode_id)){
            return api_output_error(1001,'二维码ID不存在');
        }
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $data =  $serviceSmartQrCode->addRecord($qrcode_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }
    /**
     * Notes:上传二维码图片
     * @return \json
     * @author: weili
     * @datetime: 2020/11/4 17:49
     */
    public function qrCodeImage()
    {
        $file = $this->request->file('imgFile');
        $app_type = $this->request->post('app_type','');
        if(!$file){
            return api_output_error(1001,'请上传有效图片');
        }
        try {
            // 验证
//            validate(['imgFile' => [
//                'fileSize' => 1024 * 1024 * 10,   //10M
//                'fileExt' => 'jpg,png,jpeg,gif,ico',
//                'fileMime' => 'image/jpeg,image/jpg,image/png,image/gif,image/x-icon', //这个一定要加上，很重要！
//            ]])->check(['imgFile' => $file]);
            // 上传到本地服务器
            $savename = \think\facade\Filesystem::disk('public_upload')->putFile('qrcode', $file);
            if (strpos($savename, "\\") !== false) {
                $savename = str_replace('\\', '/', $savename);
            }
            $imgurl = app()->getRootPath() . '../upload/' . $savename;
            /*if($app_type == 'packapp'){
                // 处理图片旋转问题
                $image = imagecreatefromstring(file_get_contents($imgurl));
                $image = imagerotate($image, -90, 0);
                imagejpeg($image, $imgurl, 100);
                imagedestroy($image);
            }*/
            $http_img_url = cfg('site_url').'/upload/' . $savename;
            $fontBold = app()->getRootPath() . '/../static/fonts/PingFang Light.ttf';
            if($app_type == 'packapp'){
                $size = 90;
            }else{
                $size = 15;
            }
            $config = [
                [
                    'file_path' => $imgurl,
                    'main' => ['font' => $fontBold, 'size' => $size, 'color' => '#FF7B23', 'locate' => 9, 'offset' => [-30, -10]],
                ]
            ];
            $thisConfig = $config[0];
            $fileName = uniqid('', true) . '.png';
            $uploadDir = app()->getRootPath() . '../upload/qrcode/'.date("Ymd").'/';
            $fileUrl = cfg('site_url') . '/upload/qrcode/'.date("Ymd").'/' . $fileName;
            $saveFile = $uploadDir . $fileName;
            $image = Image::open($thisConfig['file_path']);
            $image->text(date("Y-m-d H:i:s"), $thisConfig['main']['font'], $thisConfig['main']['size'], $thisConfig['main']['color'], $thisConfig['main']['locate'], $thisConfig['main']['offset'])
                ->save($saveFile);
            $data['url'] = thumb_img($fileUrl, 200, 200, 'fill');
            $data['imageUrl_path'] = '/upload/qrcode/'.date("Ymd").'/' . $fileName;
            $data['imageUrl'] = $fileUrl;
            $params = ['savepath'=>$data['imageUrl_path']];
            invoke_cms_model('Image/oss_upload_image',$params);
            fdump_api($data,'1223',1);
            return api_output(0, $data, "成功");
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
    }

    /**
     * Notes:qrcode类别
     * @return \json
     * @author: weili
     * @datetime: 2020/11/4 17:49
     */
    public function qrCodeCate()
    {
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
       //  $phone = $info['user']['login_phone'];
        //增加工作人员判断
        // $village_id = $this->request->param('village_id', '','intval');
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            //  $village_ids=$serviceHouseVillage->getVillageIds(['area_id'=>$info['user']['area_id'],'area_type'=>$info['user']['area_type']],'area_id','street_id');
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            //   print_r($worker_village);die;
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
        }else{
            $phone = $info['user']['login_phone'];
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');

        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $data =  $serviceSmartQrCode->qrCodeCate($village_id,$wid,$phone);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }
    /**
     * Notes:用户查看记录
     * @return \json
     * @author: weili
     * @datetime: 2020/11/4 17:49
     */
    public function getRecordInfo()
    {
        $qrcode_id = $this->request->param('qrcode_id');
        if(empty($qrcode_id)){
            return api_output_error(1001,'二维码ID不存在');
        }
        $serviceSmartQrCode = new SmartQrCodeService();
        $page = $this->request->param('page',1);
        $app_type = $this->request->param('app_type','','trim');
        $add_time = $this->request->param('add_time','','string');
        $cate_id = $this->request->param('cate_id','','intval');
        try{
            $data =  $serviceSmartQrCode->getRecord($qrcode_id,$page,$app_type,$add_time,$cate_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }
    //工作人员查看记录
    public function getRecordList()
    {
        $info = $this->getLoginInfo();
        $qrcode_id = $this->request->param('qrcode_id');
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
       /* $phone = $info['user']['login_phone'];
        $village_id = $this->request->param('village_id','','intval');*/
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            //  $village_ids=$serviceHouseVillage->getVillageIds(['area_id'=>$info['user']['area_id'],'area_type'=>$info['user']['area_type']],'area_id','street_id');
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            //   print_r($worker_village);die;
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
        }else{
            $phone = $info['user']['login_phone'];
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');

        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $page = $this->request->param('page',1,'intval');
        $add_time = $this->request->param('add_time','','string');
        $cate_id = $this->request->param('cate_id','','intval');
//        if(empty($cate_id)){
//            return api_output_error(1001,'任务ID不存在');
//        }
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $data = $serviceSmartQrCode->getRecordList($village_id,$wid,$phone,$page,$add_time,$cate_id,$qrcode_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }
    //添加记录
    public function addRecord()
    {
    
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
      //   $phone = $info['user']['login_phone'];
        $app_type = $this->request->param('app_type', '');
        $param_data = $this->request->param('param_data');
//        if($app_type == 'android'){
//            if (empty($param_data['village_id'])) {
//                return api_output_error(1001,'社区ID不能为空');
//            }
//            if(empty($param_data['cate_id'])){
//                return api_output_error(1001,'二维码类别ID不存在!');
//            }
//            if(empty($param_data['qrcode_id'])){
//                return api_output_error(1001,'二维码ID不存在!');
//            }
//            $village_id = $param_data['village_id'];
//            $cate_id = $param_data['cate_id'];
//            $qrcode_id = $param_data['qrcode_id'];
//        }else {
           //  $village_id = $this->request->param('village_id', '');
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            //  $village_ids=$serviceHouseVillage->getVillageIds(['area_id'=>$info['user']['area_id'],'area_type'=>$info['user']['area_type']],'area_id','street_id');
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            //   print_r($worker_village);die;
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
        }else{
            $phone = $info['user']['login_phone'];
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');

        }
            if (empty($village_id)) {
                return api_output_error(1001, '社区ID不能为空');
            }
            $cate_id = $this->request->param('cate_id', '', 'intval');
            if (empty($cate_id)) {
                return api_output_error(1001, '二维码类别ID不存在!');
            }
            $qrcode_id = $this->request->param('qrcode_id', '', 'intval');
            if (empty($qrcode_id)) {
                return api_output_error(1001, '二维码ID不存在!');
            }
//        }
        $post = $this->request->param();
    
        $serviceSmartQrCode = new SmartQrCodeService();
        try{
            $insert_id = $serviceSmartQrCode->postRecord($village_id,$wid,$phone,$cate_id,$qrcode_id,$post);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($insert_id){
            return api_output(0,$insert_id);
        }else{
            return api_output_error(-1, '添加记录失败,请重试!');
        }

    }

    /**
     * 巡检记录轨迹
     * @author: liukezhu
     * @date : 2022/6/2
     * @return \json
     */
    public function taskPositionTrail(){
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        $cate_id = $this->request->param('cate_id','0','int');
        if(empty($cate_id)){
            return api_output_error(1001,'必传参数缺失');
        }
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
            $wid=$worker_village['wid'];
        }
        else{
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');
        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        try{
            $where=[
                ['i.village_id','=',$village_id],
                ['i.cate_id','=',$cate_id],
                ['i.wid','=',$wid]
            ];
            $data =  (new SmartQrCodeService())->getPositionRecord(1,$where);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 开启定位
     * @author: liukezhu
     * @date : 2022/5/31
     * @return \json
     */
    public function taskStartPosition(){
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        $cate_id = $this->request->param('cate_id','0','int');
        $long = $this->request->param('long','','trim');
        $lat = $this->request->param('lat','','trim');
        if(empty($cate_id)){
            return api_output_error(1001,'必传参数缺失');
        }
        if(empty($long) || empty($lat)){
            return api_output_error(1001,'缺少经纬度参数');
        }
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
            $wid=$worker_village['wid'];
        }
        else{
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');
        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $param=[
            'village_id'=>$village_id,
            'cate_id'=>$cate_id,
            'wid'=>$wid,
            'long'=>$long,
            'lat'=>$lat
        ];
        try{
            $data =  (new SmartQrCodeService())->positionIndexStart($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 写入、关闭定位
     * @author: liukezhu
     * @date : 2022/5/31
     * @return \json
     */
    public function taskRecordPosition(){
        $info = $this->getLoginInfo();
        if (isset($info['status']) && $info['status']!=1000) {
            return api_output($info['status'],[],$info['msg']);
        }
        $wid = $this->_uid;
        $index_id = $this->request->param('index_id',0,'int');
        $type = $this->request->param('type',1,'int');
        $cate_id = $this->request->param('cate_id','0','int');
        $long = $this->request->param('long','','trim');
        $lat = $this->request->param('lat','','trim');
        if(empty($cate_id)){
            return api_output_error(1001,'必传参数缺失');
        }
        if(empty($index_id)){
            return api_output_error(1001,'记录ID参数缺失');
        }
        if(!in_array($type,[1,2])){
            return api_output_error(1001,'类型参数不合法');
        }
        if(empty($long) || empty($lat)){
            return api_output_error(1001,'缺少经纬度参数');
        }
        if (empty($wid)) {
            return api_output_error(1001,'登录失败');
        }
        if ($info['login_role']==1){
            $phone = $info['user']['work_phone'];
            $serviceHouseVillage = new HouseVillageService();
            $arr=[];
            $arr['account']=$phone;
            $worker_village=$serviceHouseVillage->getHouseWorker($arr);
            if (empty($worker_village)){
                return api_output_error(1001,'未匹配到对应的小区工作人员');
            }else{
                $village_id= $worker_village['village_id'];
            }
            $wid=$worker_village['wid'];
        }
        else{
            //增加工作人员判断
            $village_id = $this->request->param('village_id', '','intval');
        }
        if (empty($village_id)) {
            return api_output_error(1001,'社区ID不能为空');
        }
        $param=[
            'village_id'=>$village_id,
            'index_id'=>$index_id,
            'cate_id'=>$cate_id,
            'wid'=>$wid,
            'long'=>$long,
            'lat'=>$lat
        ];
        try{
            $data =  (new SmartQrCodeService())->positionIndexRecord($type,$param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$data);
    }

}