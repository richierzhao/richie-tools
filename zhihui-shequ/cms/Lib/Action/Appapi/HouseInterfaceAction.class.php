<?php


class HouseInterfaceAction extends BaseAction
{
    public function dahua()
    {
        $dahua_service = D('Dahua_service');
        $dahua_service->add_department('亚夏汽车大厦2','添加设备',1);
    }
    public function time_quan_tum()
    {
        $dahua_service = D('Dahua_service');
        $detail = "{\"monday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"],\"tuesday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"],\"wednesday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"],\"thursday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"],\"friday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"],\"saturday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"],\"sunday\":[\"00:00-23:59\",\"00:00-00:00\",\"00:00-00:00\",\"00:00-00:00\"]}";
        $dahua_service->time_quan_tum($detail,'全天候可以开门','24小时开门',1);
    }
    public function card_info()
    {
        $dahua_service = D('Dahua_service');
        $res = $dahua_service->card_info('','89898989');
        var_dump($res);
    }
    public function update_card()
    {
        $dahua_service = D('Dahua_service');
        $res = $dahua_service->update_card('89898989','1234567676','2021-12-14','2023-01-01',6);
        var_dump($res);
    }
    public function addPerson()
    {
        $dahua_service = D('Dahua_service');
        $dahua_service->addPerson('亚夏汽车大厦2',0,1,1,'住户');
    }

    public function integrate_record()
    {
        $dahua_service = D('Dahua_service');
        $data = $dahua_service->swing_card_record(1,500);
        $list = $data['data']['pageData'];
        var_dump($list);exit;
    }

    public function add()
    {
        $dahua_service = D('Dahua_service');
        $res = $dahua_service->get_door_device();var_dump($res);
        //$res = $dahua_service->add_department('亚夏汽车大厦Test6','添加设备',1); //添加部门
        /*$res = $dahua_service->time_quan_tum();
        fdump_api($res,'1207',1);*/
        $res = ['status'=>1,'department_id'=>12];
        fdump_api($res,'1207',1);
        if($res['status']){
            $department_id = $res['department_id'];
            //$res = $dahua_service->add_identity('员工6',0,1,1,'员工');  //添加身份
            $res = $res = ['status'=>1,'identity_id'=>16];
            fdump_api($res,'1207',1);
            if($res['status']){
                $identity_id = $res['identity_id'];
                $code = $dahua_service->create_code();
                //$res = $dahua_service->addPerson('身份证','341281199004249201',$name='小明',$code,$department_id,$sex='男',$birthday='2018-11-03',$phone='18895319187',$status='在职',$identity_id);  //添加人员
                $code = 'sg3h7GTbmw';
                $res = array (
                    'status' => 1,
                    'person_id' => 9,
                );
                fdump_api([$res,$code],'1207',1);
                if($res['status']){
                    import('@.ORG.face.word_encryption');
                    $word_encryption = new word_encryption();
                    // 针对加密图片解密
                    $imgUrl = $word_encryption->text_decrypt('W8n5JJHQ35tHpsUbQNk2yn++p2nnS6isew51PRfKRRO1IAMFxxpnKWHLiqPReeLGtaIpan37n/LveQ');
                    $imgUrl = D('Image')->transform_image($imgUrl);
                    $imgUrl = thumb_img($imgUrl, 640, 480, '', true);
                    $img = $dahua_service->imgToBase64($imgUrl);
                    $res = $dahua_service->save_mobile_base64_image_to_byte($code,$img); //上传人员头像
                    fdump_api([$res,$img],'1207',1);
                    $res = $dahua_service->open_batch(9,'89898989','0','0','ACTIVE','2021-12-8','2022-12-8',123456,'1');  //开卡
                    fdump_api([$res],'1207',1);
                    $res = $dahua_service->door_authority_update('89898989',4,[
                        ['privilegeType'=>1,'resouceCode'=>'1000005$7$0$0'],
                    ]);
                    fdump_api([$res],'1207',1);
                }
            }
        }
    }




    /**
     * 获取访客和主人信息
     * @author lijie
     * @date_time 2020/09/02 9:47
     * @return \json
     */
    public function visitorInfo()
    {
        $visitor_id = I('visitor_id',0);
        $village_id = I('village_id',0);
        if(!$visitor_id || !$village_id)
            $this->returnCode('20090005');
        $uid = $this->_uid;
        if(!$uid)
            $this->returnCode('20000009');
        if(!M('House_village_user_bind')->where(['uid'=>$uid,'village_id'=>$village_id,'status'=>1,'type'=>4])->find())
            $this->returnCode('20090248');
        $data = M('House_village_visitor')
            ->join('as v LEFT JOIN '.C('DB_PREFIX').'house_village_user_bind as hvb ON v.owner_uid = hvb.uid ')
            ->field('v.visitor_name,v.visitor_phone,v.owner_name,v.owner_phone,v.owner_address,hvb.type,v.add_time')
            ->where(['v.id'=>$visitor_id])
            ->find();
        if(!empty($data)){
            $todaydate=date('Y-m-d');
            $todaytime=strtotime($todaydate);
            $todaytime_end=$todaytime+86400;
            $data['is_ewm_expire']=0;
            $data['ewm_expire_tips']='';
            if($data['add_time'] < $todaytime){
                $data['is_ewm_expire']=1;
                $data['ewm_expire_tips']='访客二维码已过期，前重新申请';
            }
            if($data['add_time'] >= $todaytime_end){
                $data['is_ewm_expire']=1;
                $data['ewm_expire_tips']='您的到访时间是'.date('Y-m-d',$data['add_time']).'，请访客重新登记生成二维码';
            }
            $data['add_time'] = date('Y-m-d',$data['add_time']);
        }else{
            $data=array();
        }

        $this->returnCode(0, $data);
    }

    //确认通行
    public function chk_visitor_pass()
    {
        $visitor_id = I('visitor_id',0);
        $visitor_id=intval($visitor_id);
        $village_id = I('village_id',0);
        $village_id=intval($village_id);
        if (!$visitor_id) {
            $this->returnCode('20090171');
        }
        $uid = $this->_uid;
        if($uid<1){
            $this->returnCode('20000009');
        }
        $user_bind=M('House_village_user_bind')->where(['uid'=>$uid,'village_id'=>$village_id,'status'=>1,'type'=>4])->find();
        if(empty($user_bind)){
            $this->returnCode('20090248');
        }
        $database_house_village_visitor = D('House_village_visitor');
        $visitordata=$database_house_village_visitor->where(array('id'=>$visitor_id))->find();
        if(empty($visitordata)){
            $this->returnCode('20090198');
        }
        $nowtime= time();
        $todaydate=date('Y-m-d');
        $todaytime=strtotime($todaydate);
        $todaytime_end=$todaytime+86400;
        if($visitordata['add_time'] < $todaytime){
            $this->returnCodeError('访客二维码已过期，前重新申请');
        }
        if($visitordata['add_time'] >= $todaytime_end){
            $this->returnCodeError('您的到访时间是'.date('Y-m-d',$visitordata['add_time']).'，请访客重新登记生成二维码');
        }

        $database_house_village_visitor = D('House_village_visitor');
        $where=array();
        $where['id'] = $visitor_id;
        $data['status'] = 2;
        $data['pass_time'] = $nowtime;
        $result = $database_house_village_visitor->where($where)->save($data);
        if (!$result) {
            $this->returnCode('20120040');
        } else {
            $house_village_visitor_pass=M('House_village_visitor_pass');
            $addArr=array('visitor_id'=>$visitor_id);
            $addArr['village_id']=$village_id;
            $addArr['uid']=$uid;
            $addArr['user_bind_id']=$user_bind['pigcms_id'];
            $addArr['phone']=$user_bind['phone'];
            $addArr['uname']=$user_bind['name'];
            $addArr['addtime']=$nowtime;
            $house_village_visitor_pass->data($addArr)->add();
            $this->returnCodeOk('放行成功');
        }
    }

    /**
     * 获取小区用户信息
     * @author lijie
     * @date_time 2020/09/01 14:35
     * @return \json
     */
    public function userBindInfo()
    {
        $village_id = I('village_id',0);
        $pigcms_id = I('pigcms_id',0);
        if(!$pigcms_id || !$village_id)
            $this->returnCode('20090005');
        $uid = $this->_uid;
        if(!$uid)
            $this->returnCode('20000009');
        if(!M('House_village_user_bind')->where(['uid'=>$uid,'village_id'=>$village_id,'status'=>1,'type'=>4])->find())
            $this->returnCode('20090248');
        $data = M('House_village_user_bind')
            ->where(['pigcms_id'=>$pigcms_id])
            ->field('name,phone,uid,single_id,floor_id,layer_id,layer_num,room_addrss,address,vacancy_id,id_card as cardid,village_id')
            ->find();
        $data['address'] = D('House_village')->get_single_floor_room($data['single_id'],$data['floor_id'],$data['layer_id'],$data['vacancy_id'],$data['village_id']);
        $this->returnCode(0, $data);
    }

    /**
     * 未绑定社区提示语
     * @author lijie
     * @date_time 2020/12/09
     */
    public function getTip()
    {
        $village_id = $_POST['village_id'];
        if(!$village_id)
            $this->returnCode('20090005');
        $info = D('House_village')->get_village_info($village_id,'property_id,property_phone');
        $data = [];
        if($info){
            // 三方楼宇只有是 业主家属租客显示
            if (empty($this->thirdConfig)) {
                import('@.ORG.ThirdAccess.thirdConfig');
                $this->thirdConfig = new thirdConfig();
            }
            // 存在三方对应物业id 查询下是否已经存在了对应物业
            $whereThirdConfig = [
                'businessType' => 'village',
                'businessId' => $village_id,
                'thirdType' => 'linghui',
            ];
            try {
                $thirdConfigInfo = $this->thirdConfig->getHouseThirdConfig($whereThirdConfig);
            } catch (\Exception $e) {
                fdump_api(['House-linkModel-replace_village_parameter',$whereThirdConfig,$e->getMessage()],'thirdConfigLog');
            }
            $now_user = D('User')->get_user($this->_uid);
            if ($thirdConfigInfo && $thirdConfigInfo['thirdSite'] && $thirdConfigInfo['thirdId']) {
                $thirdBaseUrl = 'https://'.$thirdConfigInfo['thirdSite'];
                $appid = trim($this->config['third_building_appid']);
                $key = md5($appid.$now_user['phone']);
                $referer = $thirdBaseUrl . "/h5/#/pages/community/buildingBindApply?key={$key}&phone={$now_user['phone']}&build_id={$thirdConfigInfo['thirdId']}&third_type=wechat";
                $house_name = $this->config['house_name']?$this->config['house_name']:'小区';
                if (!$now_user['phone']) {
                    $content = "您不属于当前{$house_name}，需要先绑定手机号码然后去绑定{$house_name}？";
                    $btnText = '先绑定手机号';
                    $btnUrl = get_base_url("pages/my/newnumber?back=". urlencode($referer));
                } else {
                    $content = "您不属于当前{$house_name}，是否去绑定{$house_name}？";
                    $btnText = '去绑定';
                    $btnUrl = $referer;
                }
                $data['content'] = $content;
                $data['btnText'] = $btnText;
                $data['btnUrl'] = $btnUrl;
            }

            $where['uid'] = $this->_uid;
            $where['village_id'] = $village_id;
            $where['status'] = 2;
            $res = M('House_village_user_bind')->where($where)->find();
            if($res){
                $data['pigcms_id'] = intval($res['pigcms_id']);
                $data['tip'] = '您有一间房间申请入住正在审核中，可联系物业咨询进度,物业电话：'.$info['property_phone'];
            }else{
                $data['tip'] = '';
            }
        }else{
            $data['tip'] = '';
        }
        $this->returnCode(0, $data);
    }

    /**
     * 获取工作人员推广二维码
     * @author lijie
     * @date_time 2020/12/09
     */
    public function villageSpreadCode()
    {
        $base_url = D('House_village')->base_url;
        $qrcode_url = $this->config['site_url'].$base_url.'pages/village/my/villagelist?spread_uid='.$this->_uid;
        $res = $this->config['site_url'].U('get_own_qrcode',array('qrCon'=>urlencode(htmlspecialchars_decode($qrcode_url))));
        $data['qr_code'] = $res;
        $this->returnCode(0, $data);
    }

    public function get_own_qrcode($qrCon, $size = 8,$is_down = true, $outfile = false){
        header('Content-Type: image/png');
        ob_clean();
//        $qrCon = $_GET['qrCon'];
        import('@.ORG.phpqrcode');
//        $size = $_GET['size'] ? $_GET['size']: 10;
//        $is_down = $_GET['down'] ? true: false;
        QRcode::png(htmlspecialchars_decode(urldecode($qrCon)),$outfile,0,$size,1,$is_down);
    }

     /**
      * 根据UID获取人脸图片
      */
    public function face_img_info() {
        $d_house_face_img = M('House_face_img');
        $uid = $_POST['uid'];
        if ($uid>0) {
            $face_img_list = $d_house_face_img->where(array('uid' => $uid, 'status'=>['in', [0,3]], 'img_url' => array('neq', '')))->order('id asc')->limit(5)->select();
        } else {
            $face_img_list = [];
        }
        if($face_img_list){
            import('@.ORG.face.word_encryption');
            $word_encryption = new word_encryption();
            foreach($face_img_list as $kk=>&$vv){
                if (3==$vv['status']) {
                    // 加密的图片解密
                    $vv['img_url'] = $word_encryption->text_decrypt($vv['img_url']);
                }
                $vv['face_img_url'] = thumb_img($vv['img_url'], 200, 200, 'fill');
            }
        }else{
            $face_img_list = [];
        }

        $now_village_bind['face_img'] =$face_img_list;
        $this->returnCode(0, $now_village_bind);
    }

    /**
     * 上传人脸图片
     */
    public function face_img_add() {
        $face_img = $_POST['face_img'];
        $uid = !empty($_POST['uid'])?$_POST['uid']:0;
        if (empty($face_img)) {
            $this->returnCodeError('请上传人脸识别图片！');
        }
        if ($face_img && is_string($face_img)) {
            $face_img = explode(';',$face_img);
        }
        if (count($face_img)<1) {
            $this->returnCodeError('请最少上传1张图片！');
        }
        $d_house_face_img = M('House_face_img');
        $data = array();
        $img = array();
        $img['uid'] = $uid;
        $img['add_time'] = time();
        $img['status'] = 3;
        import('@.ORG.face.word_encryption');
        $word_encryption = new word_encryption();
        foreach ($face_img as $val) {
            if ($val) {
                // 图片加密
                $val =  $word_encryption->text_encryption($val);
                $img['img_url'] = $val;
                $data[] = $img;
            }
        }
        if (empty($data)) {
            $this->returnCodeError('请上传人脸识别图片！');
        }
        $save = array(
            'status' => 1,
            'del_time' => time()
        );
        // 删除现有图片 添加新图片
        if($uid)
            $d_house_face_img->where(array('uid' => $uid,'status' => ['in', [0,3]]))->data($save)->save();
        $face_img_id = [];
        foreach ($data as $v){
            $tip = $d_house_face_img->add($v);
            $face_img_id[] = $tip;
        }
        $res['info'] = $face_img_id;
        $this->returnCode(0, $res);
    }

    /**
     * 获取默认小区
     */
    public function get_default_village()
    {
        if (empty($this->_uid)) {
            // 查询下客户登录最后一次进入的小区 如果记录不一致  新加记录
            $user_last_village_id = M('House_village_select_log')->where(['uid'=>$this->_uid,'type'=>1])->order('id DESC')->getField('village_id');
        }
        if (empty($user_last_village_id)){
            $whereVillage = ['i.is_default'=>1,'v.status' => 1];
            $village_info = M('House_village_info')
                ->join('AS i left join ' . C('DB_PREFIX') . 'house_village v on v.village_id =i.village_id')
                ->where($whereVillage)->field('i.village_id,v.village_name')->find();
            if(!empty($village_info)){
                $arr['village_id'] = $village_info['village_id'];
                $arr['village_name'] = $village_info['village_name'];
            } else{
                $arr['village_id'] = '';
                $arr['village_name'] = '';
            }
        }else{
            $village_info = M('House_village')->where(['village_id'=>$user_last_village_id])->field('village_id,village_name')->find();
            if(!empty($village_info)){
                $arr['village_id'] = $village_info['village_id'];
                $arr['village_name'] = $village_info['village_name'];
            } else{
                $arr['village_id'] = '';
                $arr['village_name'] = '';
            }
        }

        $this->returnCode(0,$arr);
    }

    public function test(){
        //echo 1;die;
        import('@.ORG.plan.plan_sub_dahua_door_record');
        $model = new plan_sub_dahua_door_record();
        $model->runTask();
    }
}