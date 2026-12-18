<?php

/**
 * Created by PhpStorm.
 * User: 郭先森
 * Date: 2019/9/24
 * Time: 17:01
 */
class HouseApiAction  extends BaseAction
{
    protected $urlTot = '/static/images/user_avatar.jpg';
    // 跳转路径处理
    protected  $referer_url_msg = array(
        'village_appoint_list' => '/wap.php?g=Wap&c=House&a=village_appointlist', // 社区功能库-推荐预约
        'ride_list' => '/wap.php?g=Wap&c=Ride&a=ride_list',// 社区功能库-社区顺风车
        'house_phone' => '/wap.php?g=Wap&c=Housephone&a=index',// 社区功能库-常用电话列表
        'village_meal_list' => '/wap.php?g=Wap&c=House&a=village_meallist',// 社区功能库-推荐餐饮
        'village_group_list' => '/wap.php?g=Wap&c=House&a=village_grouplist',// 社区功能库-推荐团购
        'village_my_pay_lists' => '/wap.php?g=Wap&c=House&a=village_my_paylists',// 社区功能库-缴费订单列表
        'village_my_bind_family_add' => '/wap.php?g=Wap&c=House&a=village_my_bind_family_add',// 社区功能库-绑定家属
        'village_my_bind_family_list' => '/wap.php?g=Wap&c=House&a=village_my_bind_family_list',// 社区功能库-绑定家属列表
        'village_activity_list' => '/wap.php?g=Wap&c=House&a=village_activitylist',// 社区功能库-社区活动
        'village_my_pay' => '/wap.php?g=Wap&c=House&a=village_my_pay',// 社区功能库-社区缴费
        'village_manager_list' => '/wap.php?g=Wap&c=House&a=village_manager_list',// 社区功能库-社区管家
        'express_service_list' => '/wap.php?g=Wap&c=Library&a=express_service_list',// 社区功能库-快递代收
        'visitor_list' => '/wap.php?g=Wap&c=Library&a=visitor_list',// 社区功能库-访客登记
        'shop' => '/wap.php?g=Wap&c=House&a=shop',// 社区功能库-推荐外卖
        'crowd_sourcing' => '/wap.php?g=Wap&c=Crowdsourcing&a=index',// 社区功能库-众包
        'visitor_list_open' => '/wap.php?g=Wap&c=Library&a=visitor_list_open',// 社区功能库-智能访客开门
    );

    protected $referer_new_url = array(
        'village_news_list' => 'pages/village/index/notice?type=property',// 社区功能库-社区新闻分类
        'village_my' => 'pages/village_menu/my?type=property',// 社区功能库-个人中心
        'village_my_repair' => 'pages/village/my/waterReport?type=1',// 社区功能库-在线报修
        'village_my_utilities' => 'pages/village/my/waterReport?type=2',// 社区功能库-水电煤上报
        'village_my_repair_lists' => 'pages/village/my/waterReportlist?type=1',// 社区功能库-在线报修列表
        'village_my_utilities_lists' => 'pages/village/my/waterReportlist?type=2',// 社区功能库-水电煤上报列表
        'village_my_suggest' => 'pages/village/my/waterReport?type=3',// 社区功能库-投诉建议
        'house_service' => 'pages/village_menu/convenient?type=property',// 社区功能库-便民服务
        'village_my_suggest_list' => 'pages/village/my/waterReportlist?type=3',// 社区功能库-投诉建议列表
        'house_meter_new_collect'=>'pages/houseMeter/NewCollectMoney/liveExpenses?xtype=property',
    );

    protected $send_time_type = [];

    private function getHasConfig($village_id, $field)
    {
        $database_house_village = D('House_village');
        $house_village_info = $database_house_village->get_one($village_id, $field);
        $config_info = $house_village_info[$field];
        return $config_info;
    }

    public function check_village_session($village_id, $pigcms_id = 0)
    {
        if (!empty($village_id)) {
            $where['uid'] = $this->_uid;
            $where['village_id'] = $village_id;
            $where['status'] = ['not in', [0,3,4]];
            // 房间
            if ($pigcms_id) {
                $where['pigcms_id'] = $pigcms_id;
            }
            $House_village_user_bindModel = D('House_village_user_bind');
            $bind_village_list = $House_village_user_bindModel->field(true)->where($where)->order('`pigcms_id` DESC')->select();
            if ($pigcms_id && empty($bind_village_list)) {
                unset($where['pigcms_id']);
                $bind_village_list = $House_village_user_bindModel->field(true)->where($where)->order('`pigcms_id` DESC')->select();
            }

            if (!$bind_village_list) {
                $bind_village_list = $House_village_user_bindModel->where(array('uid' => $this->_uid, 'village_id' => $village_id, 'parent_id' => array('neq', 0)))->order('`pigcms_id` DESC')->select();
                if (!$bind_village_list) {
                    $bind_village_list = $House_village_user_bindModel->field(true)->where(array('uid' => $bind_village_list[0]['parent_id'], 'village_id' => $village_id))->order('`pigcms_id` DESC')->select();
                }
            }
            if (!empty($bind_village_list)) {
                if (count($bind_village_list) == 1) {
                    return $bind_village_list[0];
                } else {
                    return array();
                }
            }
        } else {
            return array();
        }
    }

    public function index()
    {
        $res = [];
        $village_id = I('village_id', 0, 'intval');
        if (empty($village_id)) {
            $this->returnCode('20090005');
        }

        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        $property_id = I('property_id',0);
        if($wxapp_own_village_id){
            $property_name_info = M('House_property')->where(['id'=>$wxapp_own_village_id])->field('property_name,property_short_name')->find();
            $res['page_title'] = trim($property_name_info['property_short_name']) ? trim($property_name_info['property_short_name']) : trim($property_name_info['property_name']);
        }elseif($property_id){
            $property_name_info = M('House_property')->where(['id'=>$property_id])->field('property_name,property_short_name')->find();
            $res['page_title'] = trim($property_name_info['property_short_name']) ? trim($property_name_info['property_short_name']) : trim($property_name_info['property_name']);
        }else{
            $res['page_title'] = $this->config['wechat_name'];
        }
        $now_village = D('House_village')->field('village_id,province_id,city_id,property_id,is_platform_guess,village_name,street_id,community_id')->where(array('village_id'=>$village_id))->find();
        $res['Popup'] = array();
        // 首页是否处于游客
        $tourist = $this->getHasConfig($village_id, 'tourist');
        $pigcms_id = I('pigcms_id',0);
        if($pigcms_id) {
            $bind_info = $this->check_village_session($village_id, $pigcms_id);
        }

        // 返回值 is_house_bind  0: 游客状态 1:　需要绑定 2： 跳转路径 is_redirect 数据
        $viewpage = I('viewpage', '');// 如果是后台访问，直接以游客模式访问
        if ($tourist != 1 && !$viewpage) {
            $pigcms_id = I('pigcms_id');
            $bind_info = $this->check_village_session($village_id, $pigcms_id);
//            $base_url = D('House_village')->base_url;
            if (!empty($bind_info)) {
                if ($bind_info['status'] == 2) {
                    $res['is_house_bind'] = 2;
                    $res['is_redirect'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=my_village_list';
                } else {
                    $res['is_house_bind'] = 0;
                    $res['is_redirect'] = '';
                }
            } else {
                if (empty($bind_info) && !$pigcms_id) {
                    $bind_info = $this->check_village_session($village_id, 0);
                    if (!empty($bind_info)) {
                        if ($bind_info['status'] == 2) {
                            $res['is_house_bind'] = 2;
                            $res['is_redirect'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=my_village_list';
                        } else {
                            $res['is_house_bind'] = 0;
                            $res['is_redirect'] = '';
                        }
                    } else {
                        $res['is_house_bind'] = 1;
                        $res['is_redirect'] = '';
                    }
                } else {
                    $res['is_house_bind'] = 0;
                    $res['is_redirect'] = '';
                }
            }
        } else {
            $res['is_house_bind'] = 0;
            $res['is_redirect'] = '';
        }
        $base_url = D('House_village')->base_url;
        // https://hf.pigcms.com/packapp/plat/pages/village/my/selectRooms?village_id=9
        $res['select_rooms_url'] =$this->config['site_url'] . $base_url . 'pages/village/my/selectRooms?village_id='.$village_id;
        //自动绑定一次
        if ($this->_uid) {
            $now_user = D('User')->get_user($this->_uid);
            if ($now_user['phone']) {
                D('House_village_user_bind')->bind($now_user['uid'], $now_user['phone']);
            }
            // 查询下客户登录最后一次进入的小区 如果记录不一致  新加记录
            $user_last_village_id = M('House_village_select_log')->where(['uid'=>$this->_uid])->order('id DESC')->getField('village_id');
            if ($user_last_village_id!=$village_id) {
                M('House_village_select_log')->data(['uid'=>$this->_uid,'village_id'=>$village_id,'add_time'=>time()])->add();
            }
        }
        //弹窗通知
        $floor_id = 0; $news_id=false;
        if (!empty($bind_info)) {
            $pigcms_id = I('pigcms_id');
            $where['uid'] = $this->_uid;
            $where['village_id'] = $village_id;
            $where['pigcms_id'] = $pigcms_id;
            $House_village_user_bindModel = D('House_village_user_bind');
            $bind_village_list = $House_village_user_bindModel->field(true)->where($where)->find();
            $floor_id = $bind_village_list['floor_id'];
            if ($bind_village_list) {
                $time = $bind_village_list['login_time'];//进入时间
                /**
                 * todo 查询当前用户所在通知房间的数据
                 */
                $village_news_notice_where['_string']=' ( type = 1 AND room_id = '.$bind_village_list['vacancy_id'].' ) OR (type = 0 AND village_id = '.$village_id.')';
                $news_notice=D('House_village_news_notice')->where($village_news_notice_where)->getField('news_id',true);
                if($news_notice){
                    $news_id=array_values(array_unique($news_notice));
                }
                //todo 查询指定房间
                $res['Popup'] = D('House_village_news')->get_popup_new_list($village_id, $time, $floor_id,$news_id);
                $House_village_user_bindModel->where($where)->data(array('login_time' => time()))->save();
            }
        }else{
            //todo 平台新闻查询
            $time=time();
            $news_notice=D('House_village_news_notice')->where(['village_id'=>$village_id,'type'=>0])->getField('news_id',true);
            if($news_notice){
                $news_id=array_values(array_unique($news_notice));
            }
            $res['Popup'] = D('House_village_news')->get_popup_new_list($village_id, $time, $floor_id,$news_id);
        }

        $link=A('System/link');
        $modules = D('House_link')->village_library($village_id,$this->config,$link->village_modules,'wap.php');
        $switch = C('config.house_visualize_switch') ? C('config.house_visualize_switch') : 0;
        if($modules){
            foreach ($modules as $k=>$v){
                if(intval($v['sub']) > 0){
                    unset($modules[$k]);
                }
            }
            $modules=array_column($modules, 'module');
        }
        $village_modules=[
            'switch'=>$switch,
            'modules'=>$modules
        ];

        // 小区相关信息
        $village_info = D('House_village_info')->getVillageInfo(array('village_id' => $village_id),'single_effect,multiline_effect,is_guess_like,view_num,visualization_page_type,fillet_radius,template_top,template_floor');
        // 猜你喜欢配置项
        $res['is_guess_like'] = $village_info['is_guess_like'];
        // 单行功能导航
        $single_nav = D('House_village_nav')->get_village_nav($village_id,$village_modules,$this->_uid,1);
        $res['single_nav']['list'] = $single_nav;
        $res['single_nav']['multiline_effect_config'] = $village_info['multiline_effect'];
        $res['single_nav']['view_num'] = $village_info['view_num'];

        //轮播图（展示五张，五秒轮播）
        $param = [];
        if ($bind_info) {
            if ($bind_info['id_card']) {
                $param['id_card'] = $bind_info['id_card'];
            }
            if ($bind_info['authentication_field']) {
                $param['authentication_field'] = $bind_info['authentication_field'];
            }
        }
        $param['uid'] = $this->_uid;
        $res['house_app_index_top'] = D('House_adver')->adver_list('house_app_index_top', 99, $village_id, $param,1,$village_modules);

        // 多宫格
        $res['grid_3'] = [];
        $res['grid_4'] = [];

        // 三宫格
        $grid_3 = $this->dealGridList($village_id,$village_modules,3);
        if(!empty($grid_3)){
            $res['grid_3'][] = $grid_3;
        }

        // 四宫格
        $grid_4 = $this->dealGridList($village_id,$village_modules,4);
        if(!empty($grid_4)){
            $res['grid_4'][] = $grid_4;
        }


        $param_order = [];
        $param_order[] = ['o.status','>=',0];
        $param_order[] = ['o.status','<=',50];
        // 订单列表 最新5条
        $order_list = invoke_v20_service('\app\mall\model\service\MallOrderService/getOrderUserInfoList', [$param_order,'u.nickname,u.avatar',1,5])['data']['retval'];
        if(empty($order_list)){
            $order_list = [];
        }
        $res['grid_4_order'] = $order_list;

        // 猜你喜欢 关联店铺
        $condition_guess_like = [];
        $condition_guess_like['_string'] =' village_id = '.$village_id;
        // 总平台权限
        //$resVisualizeAssign = $this->dealSysVisualizeAssign($village_id,10);
        if($switch > 0){
            $condition_guess_like['_string'] .= ' or village_id = 0';
        }

        $condition_guess_like['status'] = 1;
        $condition_guess_like['is_del'] = 0;
        $village_guess_like = D('House_village_guess_like')
            ->where($condition_guess_like)
            ->field('title,id')
            ->order('sort DESC')
            ->select();
        $res['village_guess'] = $village_guess_like;

        // 是否开启新版首页 可视化页面类型  加域名限制 如果不是营山，强制老版
            $res['visualization_page_type'] = $village_info['visualization_page_type'];
            // 头部、底部导航配置
            $res['top_menu_config'] = $village_info['template_top'];
            $res['footer_menu_config'] = $village_info['template_floor'];
            // 轮播图圆角参数
            $res['fillet_radius'] = $village_info['fillet_radius'];

        // 头部搜索按钮
        $res['top_search_btn'] = [
            'title' => '搜索',
            'bg_color' => '#FF5000',
            'color' => '#FFFFFF',
        ];

        //导航（十个，自带全部应用）D('House_village_nav')
        $village_nav = D('House_village_nav')->get_village_nav($village_id,$village_modules,$this->_uid);

        if($this->app_version >= 1501){
            $wap_index_slider = array();
            foreach ($village_nav as $key => $value) {
                $tmp_i = floor($key / 10);
                $wap_index_slider[$tmp_i][] = $value;
            }
            $res['nav'] = $wap_index_slider;

        }else{
            $village_nav = array_slice($village_nav,0,10);
            $res['nav'] = $village_nav;
        }
        $res['single_effect_config'] = $village_info['single_effect'];

        //中间栏轮播广告图（三张，手动滑动）
        $res['wap_index_center'] = D('House_adver')->adver_list('house_app_index_center', 3, $village_id,$param,2,$village_modules);

        //四图广告位（没有四张空白显示）
        $otherParam = [];
        $otherParam['uid'] = $this->_uid;
        $res['house_four_adver'] = D('House_adver')->adver_list('house_four_adver', 4, $village_id,$otherParam,5,$village_modules);

        //中部单图广告图（一张单独展示）
        $res['house_center_adver'] = D('House_adver')->adver_list('house_center_adver', 1, $village_id,$otherParam,3,$village_modules);

        //底部单图广告图（展示一到五张，单独展示）
        $res['house_footer_adver'] = D('House_adver')->adver_list('house_footer_adver', 5, $village_id,$otherParam,4,$village_modules);
        //重要通知
        //todo 查询指定房间
        $res['news_info'] = D('House_village_news')->get_notice_new($village_id,$floor_id,$news_id);
        if (!$res['news_info']) {
            $res['news_info'] = $this->getObj();
        }
        //活动
        $res['house_village_activity'] = D('House_village_activity')->get_house_village_activity_list($village_id);
        //猜您喜欢

        //保存用户所在城市
        if($this->_uid){
            $data_user['province_id'] = $now_village['province_id'];
            $data_user['city_id'] = $now_village['city_id'];
            M('User')->where(array('uid'=>$this->_uid))->data($data_user)->save();
        }
        $res['is_platform_guess'] = $now_village['is_platform_guess']?$now_village['is_platform_guess']:0;
        if($village_info['is_guess_like']>0){
            $res['is_platform_guess']="0";
        }

        //是否展示提供技术支持
        if($this->config['is_demo_domain']){
            if($now_village){
                $property = M('house_property')->where(array('id'=>$now_village['property_id']))->find();
                if($property['is_config_show'] == 1){
                    $res['footer_link'] = array(
                        'image_path' => $this->config['site_url'].'/static/images/house/fastwhale-logo.png',
                        'url' => $this->config['site_url'].'/static/pigcms_company/fastwhale/index.html',
                        'content'=>'快鲸智慧社区提供技术支持',
                        'title' => '快鲸智慧社区'
                    );


                }else{
                    $res['footer_link'] = null;
                }
            }else{
                $res['footer_link'] = null;
            }
        }else{
            $res['footer_link'] = null;
        }
        //猜你喜欢
        $config_data = D('Config_data')->get_config_data();
        $res['index_guess_like_title'] = $config_data['index_guess_like_title'] ?  L_($config_data['index_guess_like_title']) : L_('猜你喜欢');
        $res['index_guess_like_desc'] = $config_data['index_guess_like_desc'] ? L_($config_data['index_guess_like_desc']) : '';
        //猜你喜欢 新版多业务
        $res['index_guess_like_arr']  = D('Config_data')->get_index_guess_like();

        if (1==$this->config['shop_is_custom'] && $now_village['city_id']) {
            // 如果是小区独立系统 将当前主城市更换为小区所在城市
            $res['now_city'] = $this->nowCity($now_village['city_id']);
        } elseif(($this->wxapp_type == 'village' || $this->config['system_type'] == 'village') && $now_village['city_id']){
            // 如果是小区独立系统 将当前主城市更换为小区所在城市
            $res['now_city'] = $this->nowCity($now_village['city_id']);
        } else {
            $res['now_city'] = $this->nowCity($this->config['now_city']);
        }
        $shopList=[];
        if (isset($this->config['shop_is_custom'])&&$this->config['shop_is_custom']==1){
            $param_shop=[
                'cate_id'=>0,
                'page'=>1,
                'uid'=>empty($this->_uid)?0:$this->_uid,
                'pageSize'=>10,
                'group'=>'k.act_id',
                'source'=>'home',
            ];
            $shop_list= invoke_v20_service('\app\mall\model\service\activity\MallLimitedActService/activityList',$param_shop);
         // print_r($shop_list);exit;
            if (empty($shop_list['data']['error_no'])&&!empty($shop_list['data']['retval'])){
                $shopList=$shop_list['data']['retval'];
                if (abs(intval($this->config['shop_number'])) > 0){
                    $shopList=  array_slice($shopList,0,$this->config['shop_number']);
                }
                //print_r($shopList);exit;
                foreach ($shopList as &$vs){
                    $vs['act_num']=$vs['act_stock_num'];
                    if ($vs['act_stock_num']=='-1'||empty($vs['sale_num'])){
                        $vs['sold']='';
                    }else{
                        $vs['act_stock_num']=$vs['act_stock_num']+$vs['sale_num'];
                        if (empty($vs['act_stock_num'])||$vs['act_stock_num']<=0){
                            $vs['sold']='';
                        }else{
                            $vs['sold']=round($vs['sale_num']/$vs['act_stock_num']*100) .'%';
                        }
                    }
                    $vs['act_price']=$vs['limited_price'];
                    $vs['price']=$vs['lowest_price'];
                    $vs['time']=$vs['left_time'];
                   // $vs['goods_image']=file_domain().$vs['goods_image'];
                    $vs['post_url']=get_base_url('pages/shopmall_third/commodity_details?goods_id='.$vs['goods_id']);
                    $vs['list_url']=get_base_url('pages/shopmall_third/flashSale');
                }
            }
        }
        $res['shop_list']=$shopList;

        if(abs(intval($this->config['forum_is_custom'])) == 1){
            $forum_classify=D('Discuz_api')->getForumClassify($this->config['site_url']);
        }else{
            $forum_classify=[];
        }
        $res['forum_classify']=$forum_classify;
        if (1==$this->config['shop_is_custom']) {
//            $res['search_url'] = $this->config['site_url'] . $base_url . 'pages/shopmall_third/searchindex'; // 商城搜索
            $res['search_url'] = $this->config['site_url'] . $base_url . 'pages/index/search';
        } elseif($res['top_menu_config']==2 && in_array($res['visualization_page_type'],[0,1])) {//针对兼容钟祥定制 加上in_array 0,1
            $res['search_url'] = $this->config['site_url'] . $base_url . 'pages/index/search';
        } else {
            $res['search_url'] = '';
        }
        //中部轮播广告图
        $res['is_central_adver']=empty($this->config['is_central_adver']) ? 0 : 1 ;

        $res['share_info']=[
            'share_switch'=>intval($this->config['share_switch']),
            'share_url'=>$this->config['site_url'] . $base_url . 'pages/village_menu/index',
            'share_path'=>$this->config['site_url'] . $base_url . 'pages/village_menu/index',
            'share_img'=>$this->config['site_url'] . '/static/wxapp/fenxiang/default.png',
            'share_wx'=>$this->config['pay_wxapp_important'] && $this->config['pay_wxapp_username'] ? 'wxapp' : 'h5',
            'userName'=>$this->config['pay_wxapp_username'],
            'title'=>'欢迎来到【'.$now_village['village_name'].'】',
            'info'=>'小区演示推出最新智慧社区平台，邀你一起来体验。'
        ];
        $this->returnCode(0, $res);

    }

    //todo 获取论坛帖子
    public function get_forum_post(){
        if(IS_POST){
            if(abs(intval($this->config['forum_is_custom'])) != 1){
                $this->returnCode(0, []);
            }
            $id = I('classify_id');
            if (empty($id)) {
                $id=0;
            }
            $start=0;
            $limit=abs(intval($this->config['forum_number']));
            if($limit <= 0 ){
                $limit=9999;
            }
            $rel=D('Discuz_api')->getForumPost($this->config['site_url'],$id,$start,$limit);
            $this->returnCode(0, $rel);
        }
    }


    public function search_village()
    {
        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        if (empty($village_id)) {
            $this->returnCode('20090005');
        }
        $arr = [];
        $where['village_id'] = $village_id;
        if($wxapp_own_village_id)
            $where['property_id'] = $wxapp_own_village_id;
        $village_info = M('House_village')->where($where)->find();
        if ($village_info) {
            $arr['village_name'] = empty($village_info['village_name']) ? '' : $village_info['village_name'];
            if ($village_info['village_logo']) {
                $arr['village_logo'] = replace_file_domain($village_info['village_logo']);
            } elseif ($this->config['wechat_share_img']) {
                $arr['wechat_share_img'] = replace_file_domain($this->config['wechat_share_img']);
            } else {
                $arr['village_logo'] = '';
                $arr['wechat_share_img'] = '';
            }
        }
        $this->returnCode(0, $arr);
    }

    //看过通知后提示=>时间记录
    public function exit_adver()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('20090005');
        }
        $pigcms_id = I('pigcms_id');
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $where['uid'] = $this->_uid;
        $where['village_id'] = $village_id;
        $where['vacancy_id'] = $pigcms_id;
        $House_village_user_bindModel = D('House_village_user_bind');
        $res = $House_village_user_bindModel->where($where)->data(array('login_time' => time()))->save();
        $this->returnCode(0, $res);
    }

    //小区列表
    public function village_list()
    {
        $user_long = I('user_long');
        $user_lat = I('user_lat');
        if ($user_long && $user_lat && !(floatval($user_long)==0 && floatval($user_lat)==0)) {
            $long_lat = array(
                'long' => I('user_long'),
                'lat' => I('user_lat'),
            );
        }
        $return = array();

        $base_url = D('House_village')->base_url;
//        $is_redirect = $this->config['site_url'] . $base_url . 'pages/village/my/myVillage';
        $is_redirect = $this->config['site_url'] . $base_url . 'pages/village/my/selectRooms';
        //找到用户已绑定的小区
        $property_id = I('property_id', '0', 'intval');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);

        if (!$wxapp_own_village_id && isset($_POST['app_package_name']) && trim($_POST['app_package_name'])=='com.yhszkj.xhgj') {
            $wxapp_own_village_id = 20;
        }
        if($wxapp_own_village_id)
            $property_id = $wxapp_own_village_id;

        $return['bind_village_list'] = [];
        if ($this->_uid && I('page') < 2 && empty(I('keyword'))) {
            $database_house_village_user_bind = D('House_village_user_bind');
            $where['uid'] = $this->_uid;
            $where['status'] = ['not in', [3,4]];
            $parent_id_arr = $database_house_village_user_bind->where($where)->getField('pigcms_id');
            if ($this->config['is_demo_domain'] && empty($parent_id_arr)) {
                $bind_village_list = D('House_village')->get_bind_list($this->_uid, '', false, $long_lat, false, $property_id);
            } else {
                $bind_village_list = D('House_village')->get_bind_list($this->_uid, '', true, $long_lat, false, $property_id);
            }
            $now_user = D('User')->get_user($this->_uid);
            $village_ids = array();
            //判断得到用户位置
            if ($bind_village_list) {
                $rangeSort = array();
                foreach ($bind_village_list as &$village_value) {
                    if ($long_lat) {
                        $village_value['range_int'] = getDistance($village_value['lat'], $village_value['long'], $long_lat['lat'], $long_lat['long']);
                        $village_value['range'] = getRange($village_value['range_int']);
                        $rangeSort[] = $village_value['range_int'];

                    }
                    $village_ids[] = $village_value['village_id'];
                }
                $rangeSort && array_multisort($rangeSort, SORT_ASC, $bind_village_list);
            }

            $return['bind_village_list'] = $bind_village_list;
        }
        if (empty($this->_uid) && I('page') < 2 && empty(I('keyword')) && $this->config['is_demo_domain']) {
            $return['login_test'] = true;
        }
        if(empty(I('keyword'))) {
            //自动绑定一次
            if ($this->_uid) {
                $now_user = D('User')->get_user($this->_uid);
                if ($now_user['phone']) {
                    D('House_village_user_bind')->bind($now_user['uid'], $now_user['phone']);
                }
            }

            //绑定家属小区
            $database_house_village_user_bind = D('House_village_user_bind');
            $database_house_village = D('House_village');
            $where['phone'] = $now_user['phone'];
            $where['parent_id'] = array('neq', 0);
            $where['status'] = array('eq', 1);
            $parent_id_arr = $database_house_village_user_bind->where($where)->getField('pigcms_id,parent_id');

            if (!empty($parent_id_arr)) {
                $Map['pigcms_id'] = array('in', $parent_id_arr);
                $Map['hv.status'] = 1;
                $bind_family_list = $database_house_village->get_bind_family_list($Map, $long_lat, $property_id);

                foreach ($bind_family_list as $v) {
                    if (!in_array($v['village_id'], $village_ids)) {
                        $return['bind_village_list'][] = $v;
                    }
                }
            }
        }
        $database_house_village_config = D('House_village_config');
        $aHouseVillageList = D('House_village')->wap_get_list_new($long_lat, I('keyword'), I('account'), I('page'), $property_id);
        if ($aHouseVillageList) {
            foreach ($aHouseVillageList['village_list'] as $k => $v) {
                //去掉 禁止的小区
                if($v['status'] == 2)
                {
                    unset($aHouseVillageList['village_list'][$k]);
                }
           /*     $village_config = $database_house_village_config->field('village_id,village_sort')->where(array('village_id'=>$v['village_id']))->find();*/
                $return['village_list'][$k]['village_sort']=$v['village_sort'];
                $return['village_list'][$k]['village_id'] = $v['village_id'];
                $return['village_list'][$k]['village_name'] = $v['village_name'];
                $return['village_list'][$k]['village_address'] = $v['village_address'];
                $return['village_list'][$k]['range'] = $v['range'];
                $return['village_list'][$k]['village_logo'] = $v['village_logo'];

                $header_id = $v['header_id'] ? $v['header_id'] : $this->config['house_village_group_headerId'];
                $exist = M('Village_group_header')->where(array('id' => $header_id))->find();
                $header_id = $exist ? $header_id : 0;


                $property_phone = explode(' ', $v['property_phone']);
                $return['village_list'][$k]['property_phone'] = $property_phone[0];
                $return['village_list'][$k]['isverify'] = $v['isverify'];
                $return['village_list'][$k]['property_name'] = $v['property_name'];
                $return['village_list'][$k]['is_redirect'] = $is_redirect . "?village_id={$v['village_id']}";
                $return['village_list'][$k]['tourist'] = $v['tourist'];
            }
          /*  array_multisort(array_column($return['village_list'],'village_sort'),SORT_DESC,$return['village_list']);
           */
            $return['totalPage'] = $aHouseVillageList['totalPage'];
            $return['village_count'] = $aHouseVillageList['village_count'];
        } else {
            $return['village_list'] = array();
            $return['totalPage'] = 0;
            $return['village_count'] = 0;
        }
        if (empty($return['village_list'])) {
            $return['village_list'] = [];
        }
        $return['open_house_logo_show'] = intval(C('config.open_house_logo_show'));

        //如果是物业跳转过来的页面
        $referer_url_msg = $this->referer_url_msg; // 旧页面归属
        $referer_new_url = $this->referer_new_url; // 新页面归属
        $referer_type = I('referer_type', '', 'trim');
        if ($referer_url_msg && $referer_url_msg[$referer_type]) {
            $referer_url = $this->config['site_url'] . $referer_url_msg[$referer_type];
        } elseif ($referer_url_msg && $referer_new_url[$referer_type]) {
            $base_url = D('House_village')->base_url;
            $referer_url = $base_url . $referer_new_url[$referer_type];
            $referer_url = $this->config['site_url'] . $referer_url;
            if ('village_my_utilities_lists' == $referer_type) {
                $referer_url .= '&title=' . urlencode('水电煤上报');
            } elseif ('village_my_suggest_list' == $referer_type) {
                $referer_url .= '&title=' . urlencode('投诉建议');
            } elseif ('village_my_repair_lists' == $referer_type) {
                $referer_url .= '&title=' . urlencode('物业报修');
            } elseif ('village_my_utilities' == $referer_type) {
                $referer_url .= '&title=' . urlencode('水电煤上报');
            } elseif ('village_my_suggest' == $referer_type) {
                $referer_url .= '&title=' . urlencode('投诉建议');
            } elseif ('village_my_repair' == $referer_type) {
                $referer_url .= '&title=' . urlencode('物业报修');
            }
        } else {
            $referer_url = '';
        }
        $return['referer_url'] = $referer_url;



        $this->returnCode(0, $return);
    }

    //房间列表
    public function village_list_old()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20044013');
        }
        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        // 查询下客户登录最后一次进入的小区 如果记录不一致  新加记录
        $user_last_village_id = M('House_village_select_log')->where(['uid'=>$this->_uid])->order('id DESC')->getField('village_id,id');
        if ($user_last_village_id['village_id']!=$village_id) {
           $log_id= M('House_village_select_log')->data(['uid'=>$this->_uid,'village_id'=>$village_id,'add_time'=>time()])->add();
            $where_log=array('id'=>$log_id);
        }else{
            $where_log=array('id'=>$user_last_village_id['id']);
        }
        $this->get_village($village_id);
        $House_village = D('House_village_user_bind');
        $village_list = $House_village->get_user_bind_list($this->_uid, $village_id);
        $arr = array();
        if ($village_list) {
            M('House_village_select_log')->where($where_log)->data(array('type'=>1))->save();
            foreach ($village_list as $k => $v) {
                $arr[$k] = array(
                    'pigcms_id' => $v['pigcms_id'],
                    'address' => $v['type'] == 4 ? '物业工作人员' : $v['address'],
                    'usernum' => $v['usernum'],
                    'parent_id' => $v['parent_id'],
                );
            }
        } else {
            $village_list = $House_village->get_family_user_bind_list($this->_uid, $village_id);
            foreach ($village_list as $k => $v) {
                $arr[$k] = array(
                    'pigcms_id' => $v['pigcms_id'],
                    'address' => $v['type'] == 4 ? '物业工作人员' : $v['address'],
                    'usernum' => $v['usernum'],
                    'parent_id' => $v['parent_id']
                );
            }
        }
        $this->returnCode(0, $arr);
    }

    //便民工具
    public function convenient_list()
    {
        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        $now_village = $this->get_village($village_id);
        $res = [];
        $res['cat_list'] = D('House_service_category')->getAllCatListApiNew($now_village['village_id']);

        if (!$res['cat_list']) {
//            $this->house_service_test($village_id);
            $this->house_service_test_new($village_id);
            $res['cat_list'] = D('House_service_category')->getAllCatListApiNew($now_village['village_id']);

        }


        //是否展示提供技术支持
        if($this->config['is_demo_domain']){
            $where['village_id'] = $village_id;
            if($wxapp_own_village_id)
                $where['wxapp_own_village_id'] = $wxapp_own_village_id;
            $now_village = D('House_village')->where($where)->find();
            if($now_village){
                $property = M('house_property')->where(array('id'=>$now_village['property_id']))->find();
                if($property['is_config_show'] == 1){
                    $res['footer_link'] = array(
                        'image_path' => $this->config['site_url'].'/static/images/house/fastwhale-logo.png',
                        'url' => $this->config['site_url'].'/static/pigcms_company/fastwhale/index.html',
                        'content'=>'快鲸智慧社区提供技术支持',
                        'title'=>'快鲸智慧社区'
                    );

                }else{
                    $res['footer_link'] = (object)[];
                }
            }else{
                $res['footer_link'] = (object)[];
            }
        }else{
            $res['footer_link'] = (object)[];
        }
        $this->returnCode(0, $res);
    }

    // 社区电话
    public function house_phone()
    {
        $village_id = I('village_id');
        $pigcms_id = I('pigcms_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        $now_village = $this->get_village($village_id);
        $phone_list = D('House_village_phone_category')->getAllCatPhoneList($now_village['village_id']);
        $res = array();
        if ($now_village['property_phone']) {
            $now_village['property_phone'] = explode(' ', $now_village['property_phone']);
        }
        $res['now_village'] = $now_village;
        if (empty($phone_list)) {
            $phone_list = array();
        }
        $application_arr = D('Application_list')->get_application_all_auth($village_id);
        // 获取客服联系路径
        $customer_info = M('Merchant_store_kefu_customer')->where(['uid'=>$pigcms_id])->find();
        if($customer_info){
            $kf = M('Merchant_store_kefu')->where(array('id' => $customer_info['kefu_id']))->find();
        }else{
            $user_bind_info = M('House_village_user_bind')->where(['pigcms_id'=>$pigcms_id])->field('single_id')->find();
            if($user_bind_info['single_id']){
                $house_keeper_info = M('House_services_housekeeper')->where(['single_id'=>$user_bind_info['single_id']])->find();
                if($house_keeper_info['work_arr']){
                    $con['bind_uid'] = array('in',$house_keeper_info['work_arr']);
                    $kf = M('Merchant_store_kefu')->where($con)->find();
                    if(empty($kf)){
                        $kf = M('Merchant_store_kefu')->where(array('belong' => 'village', 'store_id' => $village_id))->find();
                    }
                }else{
                    $kf = M('Merchant_store_kefu')->where(array('belong' => 'village', 'store_id' => $village_id))->find();
                }
            }else{
                $kf = M('Merchant_store_kefu')->where(array('belong' => 'village', 'store_id' => $village_id))->find();
            }
        }
        if(in_array(1,$application_arr)){
            if ($village_id && $now_village['has_kefu'] == 1 && $kf && $pigcms_id) {
                $kfUrl = build_im_chat_url('villageBind_' . $pigcms_id, $kf['username'], 'villageBind2village');
                $res['kf_url'] = $kfUrl;
                $res['kf_img'] = $this->config['site_url'] . '/static/images/house/kefu.png?t=02';
                $count = count($phone_list);
                $phone_list[$count]['cat_id'] = 0;
                $phone_list[$count]['cat_name'] = '联系物业';
                $phone_list[$count]['phone_list'][0]['name'] = '在线客服';
                $phone_list[$count]['phone_list'][0]['url'] = $kfUrl;
                $phone_list[$count]['phone_list'][0]['phone'] = '';
                $phone_list[$count]['phone_list'][0]['type'] = 1;
            }
        }
        $res['phone_list'] = array_values($phone_list);
        $this->returnCode(0, $res);

    }



    //我的页面
    public function village_my()
    {

        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_type = I('pigcms_type', 1);
        $pigcms_id = I('pigcms_id',0);
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $application_arr = D('Application_list')->get_application_all_auth($village_id);
        $now_village = $this->get_village($village_id);
        if ($this->is_weixin_browser) {
            $rtn = D('Weixin_bind')->is_property_weixin($now_village['property_id'],$this->_uid);
            if($rtn['error'] == 1001){
                $res['redirect_uri'] = $this->config['site_url'].$rtn['redirect_uri'];
            }else{
                $res['redirect_uri'] = '';
            }
        } else {
            $res['redirect_uri'] = '';
        }
        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid, true);
        if($now_village['set_id_code'] == 1){
            if(empty($now_user_info['id_card'])){
                $res['set_id_code'] = true;
                $res['set_id_code_info'] = '您的身份证信息未完善，请前去完善';
            }else{
                $res['set_id_code'] = false;
                $res['set_id_code_info'] = '';
            }
        }else{
            $res['set_id_code'] = false;
            $res['set_id_code_info'] = '';
        }
        if($wxapp_own_village_id)
            $res['not_show_wallet'] = true;
        else
            $res['not_show_wallet'] = false;
        $now_user = D('User')->get_user($this->_uid);
        $res['user'] = array(
            'name' => $now_user_info['name'],
            'usernum' => $now_user_info['usernum'],
            'address' => $now_user_info['type'] == 4 ? '物业工作人员' : $now_user_info['address'],
            'type' => $now_user_info['type'],
            'memo' => $now_user_info['memo'],
            'avatar' => $now_user['avatar'],
            'url' => $this->config['site_url'] . U('Wap/My/myinfo'),
            'money' => empty($now_user['now_money']) ? 0 : $now_user['now_money'], // 金额
            'score' => empty($now_user['score_count']) ? 0 : $now_user['score_count'], // 积分
            'level' => empty($now_user['level']) ? 0 : $now_user['level'], // 等级
            'my_money_url' => $this->config['site_url'] . '/wap.php?g=Wap&c=My&a=my_money', // 我的钱包链接
            'img' => $this->config['site_url'] . '/tpl/Wap/pure/static/images/money.png'
        );
        if (empty($now_user['avatar'])) {
            $res['user']['avatar'] = $this->config['site_url'] . '/tpl/Wap/pure/static/images/pic-default.png';
        }
        if (empty($res['user'])) {
            $res['user'] = array();
        } else {
            if ($pigcms_type == 1) {
                $res['user']['url'] = str_replace('appapi.php', 'wap.php', $res['user']['url']);
            } else if ($pigcms_type == 2) {
                $res['user']['url'] = str_replace('appapi.php', 'wap_house.php', $res['user']['url']);
            }
        }


        //我的钱包下面子项全都使用数组返回 start
        //余额
        if($this->config['open_user_money'] || getFormatNumber($now_user['now_money'])){
            $res['user_link_arr'][0]['value']  = $this->_uid ? sprintf('%.2f',$now_user['now_money']) : '--';
            $res['user_link_arr'][0]['name']  = L_('余额');
            $res['user_link_arr'][0]['url']  = $this->config['site_url'].'/wap.php?g=Wap&c=My&a=my_money';
        }

        //积分
        $res['user_link_arr'][1]['value']  =  $this->_uid ? getFormatNumber($now_user['score_count']) : '--';
        $res['user_link_arr'][1]['name']  = $this->config['score_name'];
        $res['user_link_arr'][1]['url']  = $this->config['site_url'].'/wap.php?g=Wap&c=My&a=integral';

        //等级
        $level = M(_view('User_level'))->getField('level,lname');
        $now_user['lname'] = $this->_uid ? ($now_user['level'] ? $level[$now_user['level']] : 'VIP0') : '--';
        $res['user_link_arr'][2]['value']  = $this->_uid && $now_user['lname'] ? $now_user['lname'] : '--';
        $res['user_link_arr'][2]['name']  = L_('等级');
        $res['user_link_arr'][2]['url']  = $this->config['site_url'].'/wap.php?g=Wap&c=My&a=levelUpdate';

        $res['user_link_arr'] = array_values($res['user_link_arr']);
        //我的钱包下面子项全都使用数组返回 end


        $m_house_worker = M('House_worker');
        $worker_info = $m_house_worker->where(array('phone' => $now_user['phone'], 'status' => 1, 'is_del' => 0, 'village_id' => $now_user_info['village_id']))->field('wid,open_door')->find();
        if (4 == $now_user_info['type'] && $worker_info) {
            $now_user_info['worker_open_door'] = $worker_info['open_door'];
        } else {
            $now_user_info['worker_open_door'] = 1;
        }
        // 获取下社区 家属出入通知设置 是否存在
        if (0 == $now_user_info['type'] || 3 == $now_user_info['type']) {
            $is_notice = true;
        } elseif (1 == $now_user_info['type'] && 1 == $now_user_info['relatives_type']) {
            $is_notice = true;
        } else {
            $is_notice = false;
        }
        // 获取下社区临时访客信息 系统后台开启且社区开启且不为工作人员
        if ($this->config['house_village_temporary_visitor'] == 1 && $now_village['temporary_visitor_switch'] == 1 && $now_user_info['type'] != 4) {
            $is_open = true;
        } else {
            $is_open = false;
        }
        // 获取下 访客开门密码
        if ($this->config['house_door_docking_open'] == 1 && $now_village['communityId']) {
            $visitor_open_door = true;
        } else {
            $visitor_open_door = false;
        }

        $list = array();
        $base_url = D('House_village')->base_url;
        $list[0] = array(
            array(
                'title' => '我的小区',
                'url' => $this->config['site_url'] . $base_url.'pages/village/my/myVillage?village_id='.$village_id,
                'icon' => $this->config['site_url'] . '/static/images/house/my_house.png?t=02'
            ),
            //  2020/8/24   修改 start    收费管理功能
//            array(
//                'title' => '生活缴费',
//                'url' => $this->config['site_url'] . $base_url . 'pages/village/my/payMentlist?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
//                'icon' => $this->config['site_url'] . '/static/images/house/my_paylists.png?t=01'
//
//            ),
//            array(
//                'title' => '完善资料',
//                'url' => $this->config['site_url'] . $base_url . 'pages/village/my/myinfo',
//                'icon' => $this->config['site_url'] . '/static/images/house/user_info.png?t=01'
//            ),
        );
        $package_order_data = D('PrivilegePackage')->getPackageContent($now_village['property_id']);
        $content_id = $package_order_data['content'];
        $is_open_pay_management = D('House_menu_new')->getPayCostAppIsUsable($village_id);
        if($is_open_pay_management && in_array('5',$content_id)){//套餐相关购买套餐有次功能，方可使用
            //$this->returnCode('20200003');//由于您购买的套餐中不包括收费管理功能，所以导致该功能无法使用
            $list[0][] =[
                'title' => '生活缴费',
                'url' => $this->config['site_url'] . $base_url . 'pages/village/my/payMentlist?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
                'icon' => $this->config['site_url'] . '/static/images/house/my_paylists.png?t=02'
            ];
        }
        $list[0][] = [
            'title' => '完善资料',
            'url' => $this->config['site_url'] . $base_url . 'pages/village/my/myinfo?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
            'icon' => $this->config['site_url'] . '/static/images/house/user_info.png?t=02'
        ];
        $list[0][] = [
            'title' => '个人信息二维码',
            'url' => $this->config['site_url'] . $base_url . 'pages/village/visitorPass/userinfoCode?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
            'icon' => $this->config['site_url'] . '/static/images/house/erweima.png?t=02'
        ];
//          2020/8/24   修改 end    收费管理功能
        $menus_center_list = array();
        $keeper_info = D('House_village')->property_contact(0,$village_id,$pigcms_id,true);
        if ($keeper_info) {
            $menus_center_list[] = $keeper_info;
        } elseif($now_user_info['floor_id']){
            $house_floor = D('House_village_floor')->where(array('floor_id'=>$now_user_info['floor_id']))->find();
            $house_single = M('House_village_single')->where(array('id'=>$now_user_info['single_id']))->find();
            if($house_floor['floor_keeper_name'] && $house_floor['floor_keeper_phone']){
                $menus_center_list[] = array(
                    'title' => '楼栋管家',
                    'name'=>$house_floor['floor_keeper_name']?$house_floor['floor_keeper_name']:'',
                    'phone'=>$house_floor['floor_keeper_phone']?$house_floor['floor_keeper_phone']:'',
                    'head'=>$house_floor['floor_keeper_head'] ? replace_file_domain($house_floor['floor_keeper_head']):C('config.site_url') . '/static/images/user_avatar.jpg',
                    'url' => '',
                    'icon' => $this->config['site_url'] . '/static/images/house/keeper.png?t=01',
                    'wx_contact' => '',
                    'phone_icon' => $this->config['site_url'] .'/static/images/house/qywx/phone.png',
                    'wx_icon' => $this->config['site_url'] .'/static/images/house/qywx/wx.png',
                );
            }elseif($house_single['single_keeper_name'] && $house_single['single_keeper_phone']){
                $menus_center_list[] = array(
                    'title' => '楼栋管家',
                    'name'=>$house_single['single_keeper_name']?$house_single['single_keeper_name']:'',
                    'phone'=>$house_single['single_keeper_phone']?$house_single['single_keeper_phone']:'',
                    'head'=>$house_single['single_keeper_head'] ? replace_file_domain($house_single['single_keeper_head']):C('config.site_url') . '/static/images/user_avatar.jpg',
                    'url' => '',
                    'icon' => $this->config['site_url'] . '/static/images/house/keeper.png?t=01',
                    'wx_contact' => '',
                    'phone_icon' => $this->config['site_url'] .'/static/images/house/qywx/phone.png',
                    'wx_icon' => $this->config['site_url'] .'/static/images/house/qywx/wx.png',
                );
            }
        }elseif($now_user_info['single_id']){
            $house_single = M('House_village_single')->where(array('id'=>$now_user_info['single_id']))->find();
            if($house_single['single_keeper_name'] && $house_single['single_keeper_phone']){
                $menus_center_list[] = array(
                    'title' => '楼栋管家',
                    'name'=>$house_single['single_keeper_name']?$house_single['single_keeper_name']:'',
                    'phone'=>$house_single['single_keeper_phone']?$house_single['single_keeper_phone']:'',
                    'head'=>$house_single['single_keeper_head'] ? replace_file_domain($house_single['single_keeper_head']):C('config.site_url') . '/static/images/user_avatar.jpg',
                    'url' => '',
                    'icon' => $this->config['site_url'] . '/static/images/house/keeper.png?t=01',
                    'wx_contact' => '',
                    'phone_icon' => $this->config['site_url'] .'/static/images/house/qywx/phone.png',
                    'wx_icon' => $this->config['site_url'] .'/static/images/house/qywx/wx.png',
                );
            }

        }

        $list[1] = $menus_center_list;
        $menus_list = array();
//        $menus_list[] = array(
//            'title' => '我的订单',
//            'url' => $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=order_list&village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
//            'icon' => $this->config['site_url'] . '/static/images/house/my_order.png?t=01'
//        );
        if ($now_village['open_face_door'] == 1 && $now_user_info['worker_open_door'] == 1) {
            //套餐相关购买套餐有次功能，方可使用
            $third_where = [
                'type' => 'chinapopin_sichuan',
                'village_id' => $village_id,
            ];
            $third_config = M('House_village_third_config')->where($third_where)->find();
            if(in_array('7',$content_id)) {
                if ($third_config && 1==$third_config['status'] && $third_config['face_url']) {
                    $menus_list[] = array(
                        'title' => '人脸识别门禁',
                        'url' => $third_config['face_url'],
                        'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                    );
                } elseif (0 == $now_user_info['type'] || 3 == $now_user_info['type']) {
                    $where_family = array(
                        'parent_id' => $now_user_info['pigcms_id'],
                        'status' => ['not in', [3,4]]
                    );
                    $family_info = M('House_village_user_bind')->where($where_family)->field('pigcms_id')->select();
                    if (count($family_info) <= 0) {
                        $menus_list[] = array(
                            'title' => '人脸识别门禁',
                            'url' => $this->config['site_url'] . $base_url . 'pages/village/my/faceAccessControl?village_id='.$now_village['village_id'] . '&add_pigcms_id=' . $now_user_info['pigcms_id']. '&pigcms_id=' . $now_user_info['pigcms_id'],
                            'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                        );
                    } else {
                        $menus_list[] = array(
                            'title' => '人脸识别门禁',
                            'url' => $this->config['site_url'] . $base_url . 'pages/village/my/selectBindFace',
                            'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                        );
                    }
                } else {
                    $menus_list[] = array(
                        'title' => '人脸识别门禁',
                        'url' => $this->config['site_url'] . $base_url . 'pages/village/my/faceAccessControl?village_id='.$now_village['village_id'] . '&add_pigcms_id=' . $now_user_info['pigcms_id']. '&pigcms_id=' . $now_user_info['pigcms_id'],
                        'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                    );
                }
            }
            //套餐相关购买套餐有次功能，方可使用
            if(in_array('7',$content_id) || in_array('8',$content_id)) {
                if ($is_notice) {
                    $menus_list[] = array(
                        'title' => '家属出入通知',
                        'url' => $this->config['site_url'] . $base_url . 'pages/village/my/familyMembersNotice',
                        'icon' => $this->config['site_url'] . '/static/images/house/my_notice_family.png?t=01'
                    );
                }
            }
        }
        if(in_array('7',$content_id) || in_array('8',$content_id)) {
            $db_house_camera_device = M('House_camera_device');

            $camera_where = array(
                'village_id' => $now_village['village_id'],
                'is_support_look' => 1,
                'look_url' => array('neq', ''),
                'camera_status' => 0
            );
            $camera_where['_string'] = "(floor_id>0 && floor_id={$now_user_info['floor_id']}) OR (floor_id=-1)";

            $count_info = $db_house_camera_device->where($camera_where)->count();
            if ($count_info && $count_info > 0) {
                $menus_list[] = array(
                    'title' => '鹰眼服务',
                    'url' => $this->config['site_url'] . $base_url . 'pages/village/my/hawkEye',
                    'icon' => $this->config['site_url'] . '/static/images/house/camera.png?t=01'
                );
            }
        }
//        $menus_list[] = array(
//            'title' => '收货地址',
//            'url' => $this->config['site_url'] . $base_url.'pages/my/address',
//            'icon' => $this->config['site_url'] . '/static/images/house/my_address.png?t=01'
//        );
//        $menus_list[] = array(
//            'title'=>'我的帖子',
////            'url'=>$this->config['site_url'].'/wap.php?g=Wap&c=Bbs&a=my_bbs_list&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
//            'url'=>$this->config['site_url'].$base_url.'pages/village/my/myPosts?village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
//            'icon' => $this->config['site_url'].'/static/images/house/my_bbs_list.png?t=01'
//        );
//        $menus_list[] = array(
//            'title'=>$this->config['score_name'].'商城',
//            'url'=>$this->config['site_url'].'/wap.php?g=Wap&c=Gift&a=index&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
//            'icon' => $this->config['site_url'].'/static/images/house/my_gift_index.png?t=01'
//        );
//        if ($now_village['has_express_service']) {
//            $menus_list[] = array(
//                'title' => '快递管理',
//                'url' => $this->config['site_url'] . $base_url.'pages/village/my/expressManagement?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
//                'icon' => $this->config['site_url'] . '/static/images/house/my_express.png?t=01'
//            );
//        }
//        if ($now_village['has_express_send']) {
//            $menus_list[] = array(
//                'title' => '快递代发',
//                'url' => $this->config['site_url'] . '/wap.php?g=Wap&c=Library&a=express_send_list&village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
//                'icon' => $this->config['site_url'] . '/static/images/house/my_express.png?t=01'
//            );
//        }
//        if(in_array('28',$application_arr)){
//            $menus_list[] = array(
//                'title'=>'访客登记',
//                'url'=>$this->config['site_url'].$base_url.'pages/village/my/visitorRegistration?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
//                'icon' => $this->config['site_url'].'/static/images/house/my_visitor.png?t=01'
//            );
//        }

//        if ($visitor_open_door) {
//            $menus_list[] = array(
//                'title'=>'访客开门密码',
//                'url'=>$this->config['site_url'].$base_url.'pages/village/index/visitorPass',
//                'icon' => $this->config['site_url'].'/static/images/house/my_visitor_open.png?t=01'
//            );
//        }
//        if ($is_open) {
//            $menus_list[] = array(
//                'title'=>'访客开门',
//                'url'=>$this->config['site_url'].$base_url.'pages/village/index/visitorPass',
//                'icon' => $this->config['site_url'].'/static/images/house/my_visitor_open.png?t=01'
//            );
//        }
//        if(in_array('16',$application_arr)){
//            $menus_list[] = array(
//                'title'=>'物业报修',
//                'url'=>$this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=1&title='.urlencode('物业报修').'&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
//                'icon' => $this->config['site_url'].'/static/images/house/my_property_report.png?t=01'
//            );
//        }
//        if(in_array('19',$application_arr)){
//            $menus_list[] = array(
//                'title'=>'投诉建议',
//                'url'=>$this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=3&title='.urlencode('投诉建议').'&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
//                'icon' => $this->config['site_url'].'/static/images/house/my_complaint_report.png?t=01'
//            );
//        }
//        if(in_array('18',$application_arr)){
//            $menus_list[] = array(
//                'title'=>'水电煤上报',
//                'url'=>$this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=2&title='.urlencode('水电煤上报').'&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
//                'icon' => $this->config['site_url'].'/static/images/house/my_water_report.png?t=01'
//            );
//        }

        $list[2] = $menus_list;
        $menus_center_list = array();
        $menus_center_list[] = array(
            'title' => '收货地址',
            'url' => $this->config['site_url'] . $base_url.'pages/my/address?village_id='.$village_id,
            'icon' => $this->config['site_url'] . '/static/images/house/my_address.png?t=01'
        );
        //物业小程序不展示积分商城
        if(!$wxapp_own_village_id){
            $menus_center_list[] = array(
                'title'=>$this->config['score_name'].'商城',
                'url'=>$this->config['site_url'].'/wap.php?g=Wap&c=Gift&a=index&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
                'icon' => $this->config['site_url'].'/static/images/house/my_gift_index.png?t=01'
            );
        }
        $menus_center_list[] = array(
            'title' => '我的订单',
            'url' => $this->config['site_url'] . $base_url .'pages/my/my_order?state=0',
            'icon' => $this->config['site_url'] . '/static/images/house/my_order.png?t=01'
        );
        $list[3] = $menus_center_list;
        $last = array();
        // 获取客服联系路径
        if ($worker_info) {
            $kf = M('Merchant_store_kefu')->where(array('belong' => 'village', 'store_id' => $village_id, 'bind_uid' => $worker_info['wid']))->find();
            $pigcms_id = $_POST['pigcms_id'];
            if ($village_id && $now_village['has_kefu']==1 && $kf && $pigcms_id) {
                $kfUrl = build_store_im_conversation_url($kf['username'], 'village2villageBind');
                $last[] = array(
                    'title'=>'我是客服',
                    'url'=>$kfUrl,
                    'icon' => $this->config['site_url'].'/static/images/house/my_kefu.png?t=01'
                );
            }
            $is_arr = [14,20];
            //套餐相关购买套餐有次功能，方可使用
            if(in_array('14',$content_id) || in_array('20',$content_id)) {
                $last[] = array(
                    'title' => '任务列表',
                    'url' => $this->config['site_url'] . $base_url . 'pages/village/mobileMeterReading/workList',
                    'icon' => $this->config['site_url'] . '/static/images/house/qrcode.png?t=01'
                );
            }
        }
        if(4 == $now_user_info['type']){
            $last[] = [
                'title' => '推广二维码',
                'url' => $this->config['site_url'] . $base_url . 'pages/village/my_pages/invitationCode',
                'icon' => $this->config['site_url'] . '/static/images/house/erweima.png?t=01'
            ];
        }

        $last[] = array(
            'title'=>'物业电话',
            'url'=>$this->config['site_url'].$base_url.'pages/village/commonly_used/house_phone?village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
            'icon' => $this->config['site_url'].'/static/images/house/my_house_phone.png?t=01'
        );

        $list[4] = $last;
        $res['list'] = $list;
        $res['my_wallet_icon'] = $this->config['site_url'].'/static/images/house/my_wallet.png?t=01';


        //是否展示提供技术支持

        $now_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        if($now_village){
            $property = M('house_property')->where(array('id'=>$now_village['property_id']))->find();
            if($property['is_config_show'] == 1){
                $res['footer_link'] = array(
                    'image_path' => $this->config['site_url'].'/static/images/house/fastwhale-logo.png',
                    'url' => $this->config['site_url'].'/static/pigcms_company/fastwhale/index.html',
                    'content'=>'快鲸智慧社区提供技术支持',
                    'title'=>'快鲸智慧社区'
                );

            }else{
                $res['footer_link'] = (object)[];
            }
        }else{
            $res['footer_link'] = (object)[];

        }
        $this->returnCode(0,$res);


    }

    public function village_my_test()
    {

        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_type = I('pigcms_type', 1);
        $pigcms_id = I('pigcms_id');
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $application_arr = D('Application_list')->get_application_all_auth($village_id);
        $now_village = $this->get_village($village_id);
        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);


        $now_user = D('User')->get_user($this->_uid);
        $res['user'] = array(
            'name' => $now_user_info['name'],
            'usernum' => $now_user_info['usernum'],
            'address' => $now_user_info['type'] == 4 ? '物业工作人员' : $now_user_info['address'],
            'type' => $now_user_info['type'],
            'memo' => $now_user_info['memo'],
            'avatar' => $now_user['avatar'],
            'url' => $this->config['site_url'] . U('Wap/My/myinfo'),
            'money' => empty($now_user['now_money']) ? 0 : $now_user['now_money'], // 金额
            'score' => empty($now_user['score_count']) ? 0 : $now_user['score_count'], // 积分
            'level' => empty($now_user['level']) ? 0 : $now_user['level'], // 等级
            'my_money_url' => $this->config['site_url'] . '/wap.php?g=Wap&c=My&a=my_money', // 我的钱包链接
            'img' => $this->config['site_url'] . '/tpl/Wap/pure/static/images/money.png'
        );
        if (empty($now_user['avatar'])) {
            $res['user']['avatar'] = $this->config['site_url'] . '/tpl/Wap/pure/static/images/pic-default.png';
        }
        if (empty($res['user'])) {
            $res['user'] = array();
        } else {
            if ($pigcms_type == 1) {
                $res['user']['url'] = str_replace('appapi.php', 'wap.php', $res['user']['url']);
            } else if ($pigcms_type == 2) {
                $res['user']['url'] = str_replace('appapi.php', 'wap_house.php', $res['user']['url']);
            }
        }

        $m_house_worker = M('House_worker');
        $worker_info = $m_house_worker->where(array('phone' => $now_user['phone'], 'status' => array('neq', 4), 'village_id' => $now_user_info['village_id']))->field('wid,open_door')->find();
        if (4 == $now_user_info['type'] && $worker_info) {
            $now_user_info['worker_open_door'] = $worker_info['open_door'];
        } else {
            $now_user_info['worker_open_door'] = 1;
        }
        // 获取下社区 家属出入通知设置 是否存在
        if (0 == $now_user_info['type'] || 3 == $now_user_info['type']) {
            $is_notice = true;
        } elseif (1 == $now_user_info['type'] && 1 == $now_user_info['relatives_type']) {
            $is_notice = true;
        } else {
            $is_notice = false;
        }
        // 获取下社区临时访客信息 系统后台开启且社区开启且不为工作人员
        if ($this->config['house_village_temporary_visitor'] == 1 && $now_village['temporary_visitor_switch'] == 1 && $now_user_info['type'] != 4) {
            $is_open = true;
        } else {
            $is_open = false;
        }
        // 获取下 访客开门密码
        if ($this->config['house_door_docking_open'] == 1 && $now_village['communityId']) {
            $visitor_open_door = true;
        } else {
            $visitor_open_door = false;
        }

        $list = array();
        $base_url = D('House_village')->base_url;
        $list[0] = array(
            array(
                'title' => '我的小区',
                'url' => $this->config['site_url'] . $base_url.'pages/village/my/myVillage',
                'icon' => $this->config['site_url'] . '/static/images/house/my_house.png?t=01'
            ),
            array(
                'title' => '生活缴费',
                'url' => $this->config['site_url'] . $base_url . 'pages/village/my/payMentlist?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
                'icon' => $this->config['site_url'] . '/static/images/house/my_paylists.png?t=01'

            ),
        );

        $menus_center_list = array();
        if($now_user_info['floor_id']){
            $house_floor = D('House_village_floor')->where(array('floor_id'=>$now_user_info['floor_id']))->find();
            $house_single = M('House_village_single')->where(array('id'=>$now_user_info['single_id']))->find();
            if($house_floor['floor_keeper_name'] && $house_floor['floor_keeper_phone']){
                $menus_center_list[] = array(
                    'title' => '楼栋管家',
                    'name'=>$house_floor['floor_keeper_name']?$house_floor['floor_keeper_name']:'',
                    'phone'=>$house_floor['floor_keeper_phone']?$house_floor['floor_keeper_phone']:'',
                    'head'=>$house_floor['floor_keeper_head'] ? replace_file_domain($house_floor['floor_keeper_head']):C('config.site_url') . '/static/images/user_avatar.jpg',
                    'url' => '',
                    'icon' => $this->config['site_url'] . '/static/images/house/keeper.png?t=01'
                );
            }elseif($house_single['single_keeper_name'] && $house_single['single_keeper_phone']){
                $menus_center_list[] = array(
                    'title' => '楼栋管家',
                    'name'=>$house_single['single_keeper_name']?$house_single['single_keeper_name']:'',
                    'phone'=>$house_single['single_keeper_phone']?$house_single['single_keeper_phone']:'',
                    'head'=>$house_single['single_keeper_head'] ? replace_file_domain($house_single['single_keeper_head']):C('config.site_url') . '/static/images/user_avatar.jpg',
                    'url' => '',
                    'icon' => $this->config['site_url'] . '/static/images/house/keeper.png?t=01'
                );
            }
        }elseif($now_user_info['single_id']){
            $house_single = M('House_village_single')->where(array('id'=>$now_user_info['single_id']))->find();
            if($house_single['single_keeper_name'] && $house_single['single_keeper_phone']){
                $menus_center_list[] = array(
                    'title' => '楼栋管家',
                    'name'=>$house_single['single_keeper_name']?$house_single['single_keeper_name']:'',
                    'phone'=>$house_single['single_keeper_phone']?$house_single['single_keeper_phone']:'',
                    'head'=>$house_single['single_keeper_head'] ? replace_file_domain($house_single['single_keeper_head']):C('config.site_url') . '/static/images/user_avatar.jpg',
                    'url' => '',
                    'icon' => $this->config['site_url'] . '/static/images/house/keeper.png?t=01'
                );
            }

        }

        $list[1] = $menus_center_list;
        $menus_list = array();
        $menus_list[] = array(
            'title' => '我的订单',
            'url' => $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=order_list&village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
            'icon' => $this->config['site_url'] . '/static/images/house/my_order.png?t=01'
        );
        if ($now_user_info['worker_open_door'] == 1) {
            if (0==$now_user_info['type'] || 3==$now_user_info['type']) {
                $where_family = array(
                    'parent_id' => $now_user_info['pigcms_id'],
                    'status' => ['not in', [3,4]]
                );
                $family_info = M('House_village_user_bind')->where($where_family)->field('pigcms_id')->select();
                if (count($family_info)<=0) {
                    $menus_list[] = array(
                        'title' => '人脸识别门禁',
                        'url' => $this->config['site_url'] . $base_url.'pages/village/my/faceAccessControl?add_pigcms_id='.$now_user_info['pigcms_id'],
                        'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                    );
                } else {
                    $menus_list[] = array(
                        'title' => '人脸识别门禁',
                        'url' => $this->config['site_url'] . $base_url.'pages/village/my/selectBindFace',
                        'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                    );
                }
            } else {
                $menus_list[] = array(
                    'title' => '人脸识别门禁',
                    'url' => $this->config['site_url'] . $base_url.'pages/village/my/faceAccessControl?add_pigcms_id='.$now_user_info['pigcms_id'],
                    'icon' => $this->config['site_url'] . '/static/images/house/my_face_img.png?t=01'
                );
            }
            if ($is_notice) {
                $menus_list[] = array(
                    'title' => '家属出入通知',
                    'url' => $this->config['site_url'] . $base_url.'pages/village/my/familyMembersNotice',
                    'icon' => $this->config['site_url'] . '/static/images/house/my_notice_family.png?t=01'
                );
            }
        }
        $db_house_camera_device = M('House_camera_device');

        $camera_where = array(
            'village_id' => $now_village['village_id'],
            'is_support_look' => 1,
            'look_url' => array('neq',''),
            'camera_status' => 0
        );
        $camera_where['_string'] = "(floor_id>0 && floor_id={$now_user_info['floor_id']}) OR (floor_id=-1)";

        $count_info = $db_house_camera_device->where($camera_where)->count();
        if ($count_info && $count_info>0) {
            $menus_list[] = array(
                'title' => '鹰眼服务',
                'url' => $this->config['site_url'] . $base_url.'pages/village/my/hawkEye',
                'icon' => $this->config['site_url'] . '/static/images/house/camera.png?t=01'
            );
        }

        $menus_list[] = array(
            'title' => '收货地址',
            'url' => $this->config['site_url'] . $base_url.'pages/my/address',
            'icon' => $this->config['site_url'] . '/static/images/house/my_address.png?t=01'
        );
        $menus_list[] = array(
            'title' => '个人中心',
            'url' => $this->config['site_url'] . $base_url.'pages/village/my/myinfo',
            'icon' => $this->config['site_url'] . '/static/images/house/my_address.png?t=01'
        );
        $menus_list[] = array(
            'title'=>'我的帖子',
//            'url'=>$this->config['site_url'].'/wap.php?g=Wap&c=Bbs&a=my_bbs_list&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
            'url'=>$this->config['site_url'].$base_url.'pages/village/my/myPosts?village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
            'icon' => $this->config['site_url'].'/static/images/house/my_bbs_list.png?t=01'
        );
        $menus_list[] = array(
            'title'=>$this->config['score_name'].'商城',
            'url'=>$this->config['site_url'].'/wap.php?g=Wap&c=Gift&a=index&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
            'icon' => $this->config['site_url'].'/static/images/house/my_gift_index.png?t=01'
        );
        if ($now_village['has_express_service']) {
            $menus_list[] = array(
                'title' => '快递管理',
                'url' => $this->config['site_url'] . $base_url.'pages/village/my/expressManagement?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
                'icon' => $this->config['site_url'] . '/static/images/house/my_express.png?t=01'
            );
        }
//        if ($now_village['has_express_send']) {
//            $menus_list[] = array(
//                'title' => '快递代发',
//                'url' => $this->config['site_url'] . '/wap.php?g=Wap&c=Library&a=express_send_list&village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
//                'icon' => $this->config['site_url'] . '/static/images/house/my_express.png?t=01'
//            );
//        }
        if(in_array('28',$application_arr)){
            $menus_list[] = array(
                'title'=>'访客登记',
                'url'=>$this->config['site_url'].$base_url.'pages/village/my/visitorRegistration?village_id=' . $now_village['village_id'] . '&pigcms_id=' . $_POST['pigcms_id'],
                'icon' => $this->config['site_url'].'/static/images/house/my_visitor.png?t=01'
            );
        }

        if ($visitor_open_door) {
            $menus_list[] = array(
                'title'=>'访客开门密码',
                'url'=>$this->config['site_url'].$base_url.'pages/village/index/visitorPass',
                'icon' => $this->config['site_url'].'/static/images/house/my_visitor_open.png?t=01'
            );
        }
        if ($is_open) {
            $menus_list[] = array(
                'title'=>'访客开门',
                'url'=>$this->config['site_url'].$base_url.'pages/village/index/visitorPass',
                'icon' => $this->config['site_url'].'/static/images/house/my_visitor_open.png?t=01'
            );
        }
        if(in_array('16',$application_arr)){
            $menus_list[] = array(
                'title'=>'物业报修',
                'url'=>$this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=1&title='.urlencode('物业报修').'&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
                'icon' => $this->config['site_url'].'/static/images/house/my_property_report.png?t=01'
            );
        }
        if(in_array('19',$application_arr)){
            $menus_list[] = array(
                'title'=>'投诉建议',
                'url'=>$this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=3&title='.urlencode('投诉建议').'&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
                'icon' => $this->config['site_url'].'/static/images/house/my_complaint_report.png?t=01'
            );
        }
        if(in_array('18',$application_arr)){
            $menus_list[] = array(
                'title'=>'水电煤上报',
                'url'=>$this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=2&title='.urlencode('水电煤上报').'&village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
                'icon' => $this->config['site_url'].'/static/images/house/my_water_report.png?t=01'
            );
        }

        $list[2] = $menus_list;
        $last = array();
        // 获取客服联系路径
        if ($worker_info) {
            $kf = M('Merchant_store_kefu')->where(array('belong' => 'village', 'store_id' => $village_id, 'bind_uid' => $worker_info['wid']))->find();
            $pigcms_id = $_POST['pigcms_id'];
            if ($village_id && $now_village['has_kefu']==1 && $kf && $pigcms_id) {
                $kfUrl = build_store_im_conversation_url($kf['username'], 'village2villageBind');
                $last[] = array(
                    'title'=>'我是客服',
                    'url'=>$kfUrl,
                    'icon' => $this->config['site_url'].'/static/images/house/my_kefu.png?t=01'
                );
            }
            $last[] = array(
                'title'=>'任务列表',
                'url'=>$this->config['site_url'].$base_url.'pages/village/mobileMeterReading/workList',
                'icon' => $this->config['site_url'].'/static/images/house/qrcode.png?t=01'
            );



        }
        $last[] = array(
            'title'=>'物业电话',
            'url'=>$this->config['site_url'].$base_url.'pages/village/commonly_used/house_phone?village_id='.$now_village['village_id'] . '&pigcms_id='.$_POST['pigcms_id'],
            'icon' => $this->config['site_url'].'/static/images/house/my_house_phone.png?t=01'
        );
        $list[3] = $last;
        $res['list'] = $list;
        $res['my_wallet_icon'] = $this->config['site_url'].'/static/images/house/my_wallet.png?t=01';


        //是否展示提供技术支持
        if($this->config['is_demo_domain']){
            $now_village = D('House_village')->where(array('village_id'=>$village_id))->find();
            if($now_village){
                $property = M('house_property')->where(array('id'=>$now_village['property_id']))->find();
                if($property['is_config_show'] == 1){
                    $res['footer_link'] = array(
                        'image_path' => $this->config['site_url'].'/static/images/house/fastwhale-logo.png',
                        'url' => $this->config['site_url'].'/static/pigcms_company/fastwhale/index.html',
                        'content'=>'快鲸智慧社区提供技术支持',
                        'title' => '快鲸智慧社区'
                    );


                }else{
                    $res['footer_link'] = (object)[];
                }
            }else{
                $res['footer_link'] = (object)[];
            }
        }else{
            $res['footer_link'] = (object)[];
        }
        $this->returnCode(0,$res);


    }


    //	查询是否绑定了当前小区
    protected function get_user_village_info($bind_id,$village_id,$uid, $is_my=false){
        $now_user_info = D('House_village_user_bind')->get_one_by_bindId($bind_id);
        if(empty($now_user_info)){
            if ($is_my) {
                $this->returnCode('20120002');
            } else {
                $this->returnCode('20120004');
            }
        }
        $database_house_village_user_bind = D('House_village_user_bind');
        $where['parent_id|pigcms_id'] = $bind_id;
        $where['uid'] = $uid;
        $where['village_id'] = $village_id;
        $house_village_user_bind_count = $database_house_village_user_bind->where($where)->count();
        if(!$house_village_user_bind_count){
            if ($is_my) {
                $this->returnCode('20120002');
            } else {
                $this->returnCode('20120004');
            }
        }
        return $now_user_info;
    }

    //邻里
    public function bbs_list(){
        $village_id = I('village_id',0);
        $village_type = I('get.village_type','house');
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);

        $aPage	=	I('page',1);

        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $newBbsAricleList	=	D('Bbs')->newBbsAricle_list($aBbs['bbs_id'],$aPage,10,'bbs_id');

        $mezantotle = 0;
        $commenttotle = 0;
        foreach($newBbsAricleList as $k=>&$v){
            $mezan_num = D('Bbs_praise')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
            $comment_num = D('Bbs_comment')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
            $mezantotle += $mezan_num;
            $commenttotle += $comment_num;
            if($mezan_num > 0){
                $v['mezan'] = 1;//已赞
            }else{
                $v['mezan'] = 0;//未赞
            }
            if($comment_num > 0){
                $v['comment_num'] = 1;//已评论
            }else{
                $v['comment_num'] = 0;//未评论
            }
        }
        if(empty($newBbsAricleList)){
            $newBbsAricleList	=	array();
        }else{
            $newBbsAricleList	=	$this->bbsAricleFormat($newBbsAricleList);
            foreach($newBbsAricleList as $kk=>$vv){
                $isZan	=	D('Bbs')->bbsAricleGetMeZan($vv['aricle_id'], $this->_uid);
                if($isZan){
                    $newBbsAricleList[$kk]['zan']	=	D('Bbs_praise')->where(array('aricle_id'=>$vv['aricle_id']))->count();
                }else{
                    $newBbsAricleList[$kk]['zan']	=	0;
                }
                //赞列表
                $aZanList	=	D('Bbs')->bbsAricleGetZan($vv['aricle_id'],1,8);
                if($aZanList){
                    $tmp_aZanList = array();
                    foreach($aZanList as $k1=>$v1){
                        $tmp_aZanList[$v1['uid']['uid']] = $v1;
                    }

                }else{
                    $tmp_aZanList = [];
                }
                $newBbsAricleList[$kk]['aZanList'] = array_values($tmp_aZanList);
            }
//            foreach($newBbsAricleList as $kk=>$vv){
//                $isZan	=	D('Bbs')->bbsAricleGetMeZan($vv['aricle_id'],$this->_uid);
//                if($isZan){
//                    $newBbsAricleList[$kk]['zan']	=	D('Bbs_praise')->where(array('aricle_id'=>$vv['aricle_id']))->count();
//                }else{
//                    $newBbsAricleList[$kk]['zan']	=	0;
//                }
//                //评论列表
//                $aComment	=	D('Bbs')->bbsAricleComment($vv['aricle_id'],1,10);
//                if($aComment['status'] != 0){
//                    foreach($aComment['list'] as $k=>$v){
//                        if(empty($v['uid']['avatar'])){
//                            $aComment['list'][$k]['uid']['avatar']	=	$this->config['site_url'].$this->urlTot;
//                        }
//
//                        if($v['comment_fid'] != 0){
//                            $sFUid	=	D('Bbs_comment')->field('uid')->where(array('comment_id'=>$v['comment_fid']))->find();
//
//                            if($sFUid){
//                                $sFUid	=	D('User')->field(array('uid','nickname','last_time','avatar'))->where(array('uid'=>$sFUid['uid']))->find();
//                            }
//                            if(empty($sFUid['avatar'])){
//                                $sFUid['avatar']	=	$this->config['site_url'].$this->urlTot;
//                            }
//                            $aComment['list'][$k]['comment_fname']	=	$sFUid;
//                        }
//                        if($v['uid']['uid']	==	$this->_uid){
//                            $aComment['list'][$k]['uid']['status']	=	1;
//                        }else{
//                            $aComment['list'][$k]['uid']['status']	=	2;
//                        }
//                        $aComment['list'][$k]['create_time']	=	date('m-d H:i',$aComment['list'][$k]['create_time']);
//                    }
//                    $tmp_comment_list = array();
//                    foreach($aComment['list'] as $key=>$comment){
//                        if($comment['comment_fid'] == 0){
//                            $tmp_comment_list[$comment['comment_id']] = $comment;
//                        }else{
//                            $tmp_comment_list[$comment['comment_fid']]['comment_reply_list'][] = $comment;
//                        }
//                    }
//                    $newBbsAricleList[$kk]['aComment'] = array_values($tmp_comment_list);
//                }
//                //赞列表
//                $aZanList	=	D('Bbs')->bbsAricleGetZan($vv['aricle_id'],1,8);
//                if($aZanList){
//                    $tmp_aZanList = array();
//                    foreach($aZanList as $k1=>$v1){
//                        $tmp_aZanList[$v1['uid']['uid']] = $v1;
//                    }
//
//                }else{
//                    $tmp_aZanList = [];
//                }
//                $newBbsAricleList[$kk]['aZanList'] = array_values($tmp_aZanList);
//            }

        }

        $arr = array();
        $arr['newBbsAricleList'] = $newBbsAricleList;
        $arr['totle'] = $mezantotle+$commenttotle;
        //是否展示提供技术支持
        if($this->config['is_demo_domain']){
            $now_village = D('House_village')->where(array('village_id'=>$village_id))->find();
            if($now_village){
                $property = M('house_property')->where(array('id'=>$now_village['property_id']))->find();
                if($property['is_config_show'] == 1){
                    $arr['footer_link'] = array(
                        'image_path' => $this->config['site_url'].'/static/images/house/fastwhale-logo.png',
                        'url' => $this->config['site_url'].'/static/pigcms_company/fastwhale/index.html',
                        'content'=>'快鲸智慧社区提供技术支持',
                        'title'=>'快鲸智慧社区',
                    );

                }else{
                    $arr['footer_link'] = (object)[];
                }
            }else{
                $arr['footer_link'] = (object)[];
            }
        }else{
            $arr['footer_link'] = (object)[];
        }
        $this->returnCode(0,$arr);
    }


    public function bbs_list_new(){
        $village_id = I('village_id',0);
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        $village_type = I('village_type','house');
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);

        $aPage	=	I('page',1);

        $arr = [];
        $newBbsAricleList	=	M('Bbs_aricle')->order('aricle_sort desc,update_time desc')->page($aPage,10)->where(array('bbs_id'=>$aBbs['bbs_id'],'aricle_status'=>1))->select();
        $dataList = [];
        if($newBbsAricleList){
            // 预览需要的大图
            $preview_width = 900;
            $preview_height = 900;
            foreach($newBbsAricleList as $k=>&$v){
                //	查找发布文章的用户
                $user = D('User')->field(array('uid','nickname','last_time','avatar'))->where(array('uid'=>$v['uid']))->find();
                if($user['avatar']){
                    $user['avatar'] = replace_file_domain($user['avatar']);
                }else{
                    $user['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                }

                //	查找文章所属分类
                $cate	=	D('Bbs_category')->field(array('cat_id','cat_name'))->where(array('cat_id'=>$v['cat_id']))->find();

                $aricle_img = explode(';',$v['aricle_img']);
                $tmp_aricle_img = array();
                $previewimage = array();
                $img_num = count($aricle_img);
                if (!$img_num) {
                    $img_num = 0;
                }
                if ($img_num <= 1) {
                    $fill = '';
                    $width = 1000;
                    $height = 1000;
                } else {
                    $fill = 'fill';
                    $width = 400;
                    $height = 400;
                }
                foreach($aricle_img as $img){
                    if(!empty($img)){
                        $tmp_aricle_img[] = thumb_img($img, $width, $height, $fill);
                        $previewimage[] = thumb_img($img, $preview_width, $preview_height);
                    }
                }
                $aricle_img	=	$tmp_aricle_img;
                if($v['address']){
                    if(strpos($v['address'], 'a:') !== false && strpos($v['address'], ':{s:') !== false){
                        //老数据
                        $address	=	unserialize(html_entity_decode($v['address']));//兼容之前的数据
                        $address = $address['street'] . $address['street_number'];
                    }else{
                        //新数据
                        $address	=	$v['address'];
                    }
                }else{
                    $address = "";
                }
                M('Bbs_aricle')->where(array('aricle_id'=>$v['aricle_id']))->setInc('browse_num');
                if($this->_uid){
                    $mezan_num = D('Bbs_praise')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
                    $comment_num = D('Bbs_comment')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
                    if($mezan_num > 0){
                        $mezan = 1;//已赞
                    }else{
                        $mezan = 0;//未赞
                    }
                    if($comment_num > 0){
                        $comment_num = 1;//已评论
                    }else{
                        $comment_num = 0;//未评论
                    }
                }else{
                    $mezan = 0;//未赞
                    $comment_num = 0;//未评论
                }

                $list = array(
                    'aricle_id'=>$v['aricle_id'],
                    'user'=>$user,
                    'cate'=>$cate,
                    'aricle_title' => $v['aricle_title'],
                    'aricle_img' =>$aricle_img,
                    'previewimage' =>$previewimage,
                    'address'=>$address,
                    'browse_num'=>$v['browse_num'],
                    'aricle_praise_num'=>$v['aricle_praise_num'],
                    'create_time'=>date('m-d H:s',$v['create_time']),
                    'update_time'=>date('m-d H:s',$v['update_time']),
                    'mezan'=>$mezan,
                    'comment_num'=>$comment_num,
                    'img_num'=>$img_num,
                );
                $dataList[] = $list;

            }
            foreach($dataList as $k1=>&$v1){
                $aZanList	=	D('Bbs')->bbsAricleGetZan($v1['aricle_id'],1,8);
                if($aZanList){
                    foreach($aZanList as $k2=>&$v2){
                        if($v2['create_time']){
                            unset($v2['create_time']);
                        }
                        if($v2['uid']['last_time']){
                            unset($v2['uid']['last_time']);
                        }
                        if($v2['uid']['avatar']){
                            $v2['uid']['avatar'] = replace_file_domain($v2['uid']['avatar']);
                        }else{
                            $v2['uid']['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                        }
                        $v1['aZanList'][] = $v2;
                    }
                }else{
                    $v1['aZanList'] = [];
                }
                //评论列表
                $aComment	=	D('Bbs')->bbsAricleCommentNew($v1['aricle_id'],1,3);
                $where = array('aricle_id'=>$v1['aricle_id'],'comment_status'=>1);
                $comment_sum = M('Bbs_comment')->where($where)->count();
                if($comment_sum > 3){
                    $v1['comment_sum'] = 1;
                }else{
                    $v1['comment_sum'] = 0;
                }
                $d_user = D('User');
                if($aComment){
                    foreach($aComment as $kkk=>&$vvv){

                        $vvv['create_time'] = date('m-d H:s',$vvv['create_time']);
                        if ($vvv['comment_fid']>0) {
                            $comment = M('Bbs_comment')->where(array('comment_id'=>$vvv['comment_fid']))->find();
                            $nickname = $d_user->where(array('uid'=>$comment['uid']))->getField('nickname');
                            if (!$nickname) {
                                $nickname = '';
                            }
                            $vvv['comment_fid_nickname'] = $nickname;
                        }
                        if(empty($vvv['uid']['avatar'])){
                            $vvv['uid']['avatar']	=	$this->config['site_url'].$this->urlTot;
                        } else {
                            $vvv['uid']['avatar']	= replace_file_domain($vvv['uid']['avatar']);
                        }
                    }
                    $v1['aComment'] = $aComment;
                }else{
                    $v1['aComment'] = [];
                }
            }
        }
        $arr['dataList'] = $dataList;
        $bind_info = $this->check_village_session($village_id, I('pigcms_id'));
        $meComent_num = 0;
        $meZan_num = 0;
        if($bind_info){
            $where['_string'] = " create_time >".$bind_info['message_time']." AND uid !=".$this->_uid;
            if($this->_uid){

                $village_type = I('village_type','house');
                $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);
                $aBbsAricle	=	M('Bbs_aricle')->where(array('uid'=>$this->_uid,'aricle_status'=>1,'bbs_id'=>$aBbs['bbs_id']))->select();
                if($aBbsAricle){
                    $aricle = [];
                    foreach($aBbsAricle as $k=>$value){
                        $aricle[] = $value['aricle_id'];
                    }
                    $where['aricle_id'] = array('in',$aricle);
                    $mezan_num = D('Bbs_praise')->where($where)->count();

                    if($mezan_num > 0){
                        $meZan_num = $mezan_num;
                    }else{
                        $meZan_num = 0;
                    }
                    $comment_num = D('Bbs_comment')->where($where)->count();
                    if($comment_num > 0){
                        $meComent_num =  $comment_num;
                    }else{
                        $meComent_num =  0;
                    }

                    $user_praise = D('Bbs_praise')->where($where)->order('create_time desc')->limit(1)->find();
                    $user_comment = D('Bbs_comment')->where($where)->order('create_time desc')->limit(1)->find();

                    if($user_praise && $user_comment){
                        if(intval($user_praise['create_time']) > intval($user_comment['create_time'])){
                            $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_praise['uid']))->find();
                            if($user['avatar']){
                                $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                            }else{
                                $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                            }
                        }else{
                            $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_comment['uid']))->find();
                            if($user['avatar']){
                                $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                            }else{
                                $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                            }
                        }
                    }elseif($user_praise && empty($user_comment)){
                        $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_praise['uid']))->find();
                        if($user['avatar']){
                            $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                        }else{
                            $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                        }
                    }elseif(empty($user_praise) && $user_comment){
                        $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_comment['uid']))->find();
                        if($user['avatar']){
                            $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                        }else{
                            $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                        }
                    }else{
                        $user_message_avater['avatar'] = '';
                    }
                }
            }else{
                $meZan_num = 0;
                $meComent_num =  0;
            }
            $House_village_user_bindModel = D('House_village_user_bind');
            if($aPage >= 2){
                $House_village_user_bindModel->where(array('uid'=>$this->_uid,'pigcms_id'=>$bind_info['pigcms_id'],'village_id'=>$village_id))->data(array('message_time'=>time()))->save();
            }

        }

        $arr['totle'] =  $meComent_num+$meZan_num;
        $arr['user_message_avater'] =  $user_message_avater['avatar'];

        if($this->config['is_demo_domain']){
            $con['village_id'] = $village_id;
            if($wxapp_own_village_id)
                $con['property_id'] = $wxapp_own_village_id;
            $now_village = D('House_village')->where($con)->find();
            if($now_village){
                $property = M('house_property')->where(array('id'=>$now_village['property_id']))->find();
                if($property['is_config_show'] == 1){
                    $arr['footer_link'] = array(
                        'image_path' => $this->config['site_url'].'/static/images/house/fastwhale-logo.png',
                        'url' => $this->config['site_url'].'/static/pigcms_company/fastwhale/index.html',
                        'content'=>'快鲸智慧社区提供技术支持',
                        'title'=>'快鲸智慧社区'
                    );
                }else{
                    $arr['footer_link'] = (object)array();
                }
            }else{
                $arr['footer_link'] = (object)array();
            }
        }else{
            $arr['footer_link'] = (object)[];
        }

        $this->returnCode(0,$arr);

    }

    public function bbs_list_cate_new(){
        $village_id = I('village_id',0);
        $village_type = I('village_type','house');
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);

        $aPage	=	I('page',1);

        $cat_id = I('cat_id');
        if(empty($cat_id)){
            $this->returnCode('30000006');
        }
        $arr = [];
        $newBbsAricleList	=	M('Bbs_aricle')->order('aricle_sort desc,update_time desc')->page($aPage,10)->where(array('bbs_id'=>$aBbs['bbs_id'],'aricle_status'=>1,'cat_id'=>$cat_id))->select();
        $dataList = [];
        if($newBbsAricleList){
            $preview_width = 900;
            $preview_height = 900;
            foreach($newBbsAricleList as $k=>&$v){
                //	查找发布文章的用户
                $user = D('User')->field(array('uid','nickname','last_time','avatar'))->where(array('uid'=>$v['uid']))->find();
                if($user['avatar']){
                    $user['avatar'] = replace_file_domain($user['avatar']);
                }else{
                    $user['avatar'] = $this->config['site_url'].$this->urlTot;
                }
                //	查找文章所属分类
                $cate	=	D('Bbs_category')->field(array('cat_id','cat_name'))->where(array('cat_id'=>$v['cat_id']))->find();

                $aricle_img = explode(';',$v['aricle_img']);
                $tmp_aricle_img = array();
                $previewimage = array();
                $img_num = count($aricle_img);
                if (!$img_num) {
                    $img_num = 0;
                }
                if ($img_num <= 1) {
                    $fill = '';
                    $width = 400;
                    $height = 400;
                } else {
                    $fill = 'fill';
                    $width = 200;
                    $height = 200;
                }
                foreach($aricle_img as $img){
                    if(!empty($img)){
                        $tmp_aricle_img[] = thumb_img($img, $width, $height, $fill);
                        $previewimage[] = thumb_img($img, $preview_width, $preview_height);
                    }
                }
                $aricle_img	=	$tmp_aricle_img;
                if($v['address']){
                    if(strpos($v['address'], 'a:') !== false && strpos($v['address'], ':{s:') !== false){
                        //老数据
                        $address	=	unserialize(html_entity_decode($v['address']));//兼容之前的数据
                    }else{
                        //新数据
                        $address	=	$v['address'];
                    }
                }else{
                    $address = "";
                }
                M('Bbs_aricle')->where(array('aricle_id'=>$v['aricle_id']))->setInc('browse_num');
                if($this->_uid){
                    $mezan_num = D('Bbs_praise')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
                    if($mezan_num > 0){
                        $mezan = 1;//已赞
                    }else{
                        $mezan = 0;//未赞
                    }
                }else{
                    $mezan = 0;//未赞
                }
                if($this->_uid){
                    $comment_num = D('Bbs_comment')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
                    if($comment_num > 0){
                        $comment_num = 1;//已评论
                    }else{
                        $comment_num = 0;//未评论
                    }
                }else{
                    $comment_num = 0;//未评论
                }

                $list = array(
                    'aricle_id'=>$v['aricle_id'],
                    'user'=>$user,
                    'cate'=>$cate,
                    'aricle_title' => $v['aricle_title'],
                    'aricle_img' =>$aricle_img,
                    'previewimage' =>$previewimage,
                    'address'=>$address,
                    'browse_num'=>$v['browse_num'],
                    'aricle_praise_num'=>$v['aricle_praise_num'],
                    'create_time'=>date('m-d H:s',$v['create_time']),
                    'update_time'=>date('m-d H:s',$v['update_time']),
                    'mezan'=>$mezan,
                    'comment_num'=>$comment_num,
                    'img_num' =>$img_num
                );
                $dataList[] = $list;

            }
            $d_user = D('User');
            foreach($dataList as $k1=>&$v1){
                $aZanList	=	D('Bbs')->bbsAricleGetZan($v1['aricle_id'],1,8);
                if($aZanList){
                    foreach($aZanList as $k2=>&$v2){
                        if($v2['create_time']){
                            unset($v2['create_time']);
                        }
                        if($v2['uid']['last_time']){
                            unset($v2['uid']['last_time']);
                        }
                        $v1['aZanList'][] = $v2;
                    }
                }else{
                    $v1['aZanList'] = [];
                }
                //评论列表
                $aComment	=	D('Bbs')->bbsAricleCommentNew($v1['aricle_id'],1,3);
                $where = array('aricle_id'=>$v1['aricle_id'],'comment_status'=>1);
                $comment_sum = M('Bbs_comment')->where($where)->count();
                if($comment_sum > 3){
                    $v1['comment_sum'] = 1;
                }else{
                    $v1['comment_sum'] = 0;
                }
                if($aComment){
                    foreach($aComment as &$vvv){
                        $vvv['create_time'] = date('m-d H:s',$vvv['create_time']);
                        if ($vvv['comment_fid']>0) {
                            $comment = M('Bbs_comment')->where(array('comment_id'=>$vvv['comment_fid']))->find();
                            $nickname = $d_user->where(array('uid'=>$comment['uid']))->getField('nickname');
                            if (!$nickname) {
                                $nickname = '';
                            }
                            $vvv['comment_fid_nickname'] = $nickname;
                        }
                        if(empty($vvv['uid']['avatar'])){
                            $vvv['uid']['avatar']	=	C('config.site_url') . '/static/images/user_avatar.jpg';
                        } else {
                            $vvv['uid']['avatar']	= replace_file_domain($vvv['uid']['avatar']);
                        }
                    }
                    $v1['aComment'] = $aComment;
                }else{
                    $v1['aComment'] = [];
                }
            }
        }
        $arr['dataList'] = $dataList;


        $arr['totle'] =  0;
        $category = M('Bbs_category')->where(array('cat_id'=>$cat_id))->find();
        $category['add_time'] = date('Y-m-d H:i',$category['add_time']);
        $category['last_time'] = date('Y-m-d H:i',$category['last_time']);
        $arr['category'] = $category;
        $this->returnCode(0,$arr);

    }

    public function see_list()
    {
        $arr = [];

        if(empty($this->_uid)){
            $this->returnCode('20000009');

        }
        $aBbsAricle	=	M('Bbs_aricle')->where(array('uid'=>$this->_uid,'aricle_status'=>1))->select();
        foreach($aBbsAricle as $k=>$value){
            $arice[] = $value['aricle_id'];
        }
        $where['a.uid'] = $this->_uid;

        $my_list = M('Bbs_aricle')->field('a.*,b.*,c.*')->join('AS a left join ' . C('DB_PREFIX') . 'bbs_praise b on a.aricle_id =b.aricle_id left join ' . C('DB_PREFIX') . 'bbs_comment c ON c.aricle_id =a.aricle_id')
            ->where($where)->order('b.create_time DESC,c.create_time DESC')->select();

        $arr['my_list'] = $my_list;
        $this->returnCode(0,$arr);
    }
    //	论坛文章详情接口
    public function web_bbs_aricele_details(){
        $arr = array();

        $village_id = I('village_id');
        $aricle_id	=	I('aricle_id',109);
        $page	=	I('page',1);
        $zanPageNumber	=	I('zanPageNumber',1);
        if(empty($aricle_id)){
            $this->returnCode('30000003');
        }
        M('Bbs_aricle')->where(array('aricle_id'=>$aricle_id))->setInc('browse_num');
        $cat_id		=	I('cat_id',0);
        if(empty($cat_id)){
            $cat_id	=	I('cat_id',0);
        }
        if(empty($cat_id)){
            $findCat_id	=	M('Bbs_aricle')->field('cat_id')->where(array('aricle_id'=>$aricle_id))->find();
            $cat_id	=	$findCat_id['cat_id'];
        }
        $cateName	=	M('Bbs_category')->field('cat_name')->where(array('cat_id'=>$cat_id))->find();

        $status		=	I('status',2);
        if($this->_uid){
            $mezan_num = D('Bbs_praise')->where(array('aricle_id'=>$aricle_id,'uid'=>$this->_uid))->count();
            if($mezan_num){
                if($mezan_num > 0){
                    $mezan = 1;//已赞
                }else{
                    $mezan = 0;//未赞
                }
            }else{
                $mezan = 0;//未赞
            }
        }



        $aDetails	=	D('Bbs')->bbsAricleDetailsNew($aricle_id);
        if($aDetails['uid']['uid'] == $this->_uid){
            $is_uid	=	1;
        }else{
            $is_uid	=	2;
        }
        if($aDetails && is_array($aDetails)){
            $aDteais	=	$this->bbsAricleFormatNew(array($aDetails));


            $aComment	=	D('Bbs')->bbsAricleComment($aricle_id,$page,9999);
            $d_user = D('User');
            if($aComment['status'] != 0){
                foreach($aComment['list'] as $k=>$v){
                    if(empty($v['uid']['avatar'])){
                        $aComment['list'][$k]['uid']['avatar']	=	C('config.site_url') . '/static/images/user_avatar.jpg';
                    } else {
                        $aComment['list'][$k]['uid']['avatar']	= replace_file_domain($aComment['list'][$k]['uid']['avatar']);
                    }

                    if ($v['comment_fid']>0) {
//                        $v['comment_id']
                        $comment = M('Bbs_comment')->where(array('comment_id'=>$v['comment_fid']))->find();
                        $nickname = $d_user->where(array('uid'=>$comment['uid']))->getField('nickname');
                        if (!$nickname) {
                            $nickname = '';
                        }
                        $aComment['list'][$k]['comment_fid_nickname'] = $nickname;
                    }
                    if($this->_uid){
                        if($v['uid']['uid']	==	$this->_uid){
                            $aComment['list'][$k]['uid']['status']	=	1;
                        }else{
                            $aComment['list'][$k]['uid']['status']	=	2;
                        }
                    }else{
                        $aComment['list'][$k]['uid']['status']	=	2;
                    }

                    $aComment['list'][$k]['create_time']	=	date('m-d H:i',$aComment['list'][$k]['create_time']);
                }
            }
        }

        $aZanList	=	D('Bbs')->bbsAricleGetZan($aricle_id,$zanPageNumber,9999);

        $tmp_aZanList = array();
        foreach($aZanList as $k=>$v){
            $tmp_aZanList[] = $v;
        }
        $aZanList = $tmp_aZanList;
        foreach($aZanList as $k=>$v){
            if($this->_uid){
                if($this->_uid == $v['uid']['uid']){
                    $exist	=	1;break;
                }else{
                    $exist	=	0;
                }
            }else{
                $exist	=	0;
            }

        }

        if($aDteais[0]['type']==1){
            $activity_apply_num = D('Bbs_activity_apply')->where(array('bbs_id'=>$aDteais[0]['aricle_id'],'is_del'=>0))->count();
            $aDteais[0]['activity_apply_num'] = $activity_apply_num;
        }

        if($this->_uid){
            $database_bbs_activity_apply = D('Bbs_activity_apply');
            $is_bbs_activity_apply = ($database_bbs_activity_apply->where(array('aricle_id'=>$_GET['aricle_id'],'uid'=>$this->_uid))->count()) ? true : false;
        }else{
            $is_bbs_activity_apply = false;
        }

        //评论数
        $aDteais[0]['aricle_comment_total'] = D('Bbs_comment')->where(array('aricle_id'=>$aricle_id,'comment_status'=>1))->count();

        $arr	=	array(
            'aricle_id' => $aricle_id,
            'mezan' => $mezan,
            'cat_id' => $cat_id,
            'status' => $aricle_id,
            'village_id' => $village_id,
            'index' => $cateName['cat_name'],
            'aDetails'	=>	$aDteais[0],
            'is_uid'	=>	$is_uid,
            'aComment'	=>	$aComment['list'],
            'aZanList'	=>	$aZanList,
            'exist'		=>	$exist,
            'img'		=>	$this->imgGet(),
            'page'		=>	$page,
            'is_bbs_activity_apply' => $is_bbs_activity_apply,
        );


        $this->returnCode(0,$arr);
    }

    //点赞
    public function web_bbs_aricele_zan(){

        $arr = [];
        $aricle_id	=	I('aricle_id',0);
        $type = I('mezan',1);
        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        if(empty($aricle_id)){
            $this->returnCode('30000003');
        }

        if(empty($this->_uid)){
            $this->returnCode('30010010');
        }
        if($type == 1){
            $arr['sZan']	=	D('Bbs')->NewbbsAricleZan($aricle_id,$this->_uid);

        }else{
            $arr['sZan']	=	D('Bbs')->NewbbsAricleZanCancel($aricle_id,$this->_uid);
        }
        $findCat_id	=	M('Bbs_aricle')->where(array('aricle_id'=>$aricle_id))->find();
        $arr['aricle_praise']['aricle_id'] = $aricle_id;
        $arr['aricle_praise']['create_time'] = $findCat_id['create_time'];
        $arr['aricle_praise']['id'] = $findCat_id['aricle_id'];
        $user	=	M('User')->field(array('uid','nickname','avatar','last_time'))->where(array('uid'=>$this->_uid))->find();
        if($user['avatar']){
            $user['avatar'] = replace_file_domain($user['avatar']);
        }else{
            $user['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
        }

        $arr['aricle_praise']['uid']=$user;
        $this->returnCode(0,$arr);
    }

    //取消点赞
    public function web_bbs_aricele_zan_cancel(){

        $aricle_id	=	I('aricle_id',0);

        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        if(empty($aricle_id)){
            $this->returnCode('30000003');
        }

        if(empty($this->_uid)){
            $this->returnCode('30010010');
        }
        $sZan	=	D('Bbs')->NewbbsAricleZanCancel($aricle_id, $this->_uid);
        $this->returnCode(0,$sZan);
    }



    //获取邻里分类接口论坛
    public function bbs_cate_list()
    {
        $res = array();
        $village_id = I('village_id');
        $village_type = I('village_type','house');
        $aBbs=D('Bbs')->isVillage($village_id,$village_type);
        if($aBbs['status']){
            $this->returnCode('30000002');
        }
        if($aBbs['status'] == 0){
            $this->bbs_category_test($village_id);
        }
        $res['bbs_list']	=	D('Bbs')->indexType($aBbs['bbs_id'],$village_id);
        $base_url = C('config.site_url').D('House_village')->base_url;
        $res['my_posts_url']  = $base_url.'pages/village/my/myPosts?village_id='.$village_id;
        $this->returnCode(0,$res);
    }

    //发布论坛
    public function web_bbs_aricele_wite(){
        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        $cat_id	=	I('cat_id');
        $village_type = I('village_type','house');
        $aBbs=D('Bbs')->isVillage($village_id,$village_type);
        $type = I('type',0);

        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $ban_info = M('Bbs_ban_list')->where(array('uid'=>$this->_uid,'village_id'=>$village_id))->find();
        if ($ban_info) {
            if ($ban_info['status']==1 && (($ban_info['type']==0&&($ban_info['time']+$ban_info['days']*86400)>time()) || $ban_info['type']==1)) {
                $this->returnCode('30010015');
            }
        }


        $aricle_title	=	I('aricle_title','');
        $aricle_content	=	I('aricle_content','');
        if(empty($cat_id)){
            $this->returnCode('30000006');
        }

        $aricle_content	=	str_replace("\n", "</p><p>",$aricle_content);
        $aricle_content	=	str_replace("&amp;amp;quot;", '"',$aricle_content);
        $aricle_title	=	str_replace("&amp;amp;quot;", '"',$aricle_title);
        $aricle_content	=	'<p>'.$aricle_content.'</p>';
        $inputimg	=	implode(';',I('inputimg',''));

        if($type == 0){
            $arr	=	array(
                'bbs_id'			=>	$this->aBbs['bbs_id'],
                'cat_id'			=>	$cat_id,
                'aricle_title'		=>	$aricle_title,
                'aricle_content'	=>	'',
                'uid'				=>	$this->_uid,
                'aricle_img'		=>	$inputimg,
                'aricle_status'		=>	$this->aBbs['auto_verify_post'],
                'create_time'		=>	time(),
                'update_time'		=>	time(),
                'exp_time'			=>	time(),
                'address'			=> I('address'),
                'type' 				=> 0
            );
        }else{
            $aricle_title	=	I('aricle_title_activity');


            $arr	=	array(
                'bbs_id'	=>	$this->aBbs['bbs_id'],
                'cat_id'	=>	$cat_id,
                'aricle_title'	=>	$aricle_title,
                'aricle_content'	=>	$aricle_content,
                'uid'			=>	$this->_uid,
                'aricle_img'		=>	$inputimg,
                'aricle_status'		=>	$this->aBbs['auto_verify_post'],
                'create_time'		=>	time(),
                'update_time'		=>	time(),
                'exp_time'			=>	time(),
                'address'			=> I('address'),
                'type' 				=> 1,
                'num'				=> $_POST['num'] + 0,
                'close_time'=>strtotime($_POST['activity_date'])
            );
        }

        $aAricleAdd	=	D('Bbs')->newBbsAricleWite($arr,explode(';',$inputimg));
        if(empty($aAricleAdd)){
            $this->returnCode('30020001');
        }else{
            M('Bbs_category')->where(array('cat_id'=>$cat_id))->setInc('cat_aricle_total');
            if($aBbs['auto_verify_post'] == 1){
                M('Bbs_category')->where(array('cat_id'=>$cat_id))->setInc('cat_aricle_num');
                $this->returnCodeOk(L_('文章发布成功'));
            }else{
                $con['village_id'] = $village_id;
                if($wxapp_own_village_id)
                    $con['property_id'] = $wxapp_own_village_id;
                M('House_village')->where($con)->setInc('bbs_aricle_reminder');
                $this->returnCodeOk(L_('文章发布成功'));
            }
        }

    }


    //邻里发布文章
    public function web_bbs_aricele_wite_new()
    {
        $village_id = I('village_id');
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        $cat_id	=	I('cat_id');
        $address	=	I('address','');

        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $village_type = I('village_type',0);
        if(empty($village_type)){
            $village_type = I('village_type','house');
        }
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);
        if($aBbs['status']){
            $this->returnCode('30000002');
        }
        $ban_info = M('Bbs_ban_list')->where(array('uid'=>$this->_uid,'village_id'=>$village_id))->find();
        if ($ban_info) {
            if ($ban_info['status']==1 && (($ban_info['type']==0&&($ban_info['time']+$ban_info['days']*86400)>time()) || $ban_info['type']==1))           {
                $this->returnCode('30010015');
            }
        }
        $aricle_title	=	I('aricle_title','');
        if(empty($cat_id)){
            $this->returnCode('30000006');
        }
        if ($aricle_title) {
            $check_msg = D('House_village')->msgSecCheck($aricle_title);
            if ($check_msg['errcode'] != 0) {
                fdump(date('Y-m-d H:i:s'),'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
                fdump('web_bbs_aricele_wite_new____'.__LINE__,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
                fdump($_GET,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
                fdump($_POST,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
                fdump($check_msg,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
                $this->returnCodeError('内容含有违法违规内容');
            }
        }
        $inputimg	=	implode(';',I('inputimg',[]));
        $inputimg_str = I('inputimg_str','','trim');
        $inputimg_arr = explode(';',$inputimg_str);
        if ($inputimg_arr && $inputimg_arr[0]) {
            $inputimg = $inputimg_str;
        }
        $arr	=	array(
            'bbs_id'	=>	$aBbs['bbs_id'],
            'cat_id'	=>	$cat_id,
            'aricle_title'	=>	$aricle_title,
            'aricle_content'	=>	'',
            'uid'			=>	$this->_uid,
            'aricle_img'		=>	$inputimg,
            'aricle_status'		=>	$aBbs['auto_verify_post'],
            'create_time'		=>	time(),
            'update_time'		=>	time(),
            'exp_time'			=>	time(),
            'address'			=> $address,
            'type' 				=> 0
        );
        $aAricleAdd	=	D('Bbs')->newBbsAricleWite($arr,explode(';',$inputimg));
        if(empty($aAricleAdd)){
            $this->returnCode('30020001');
        }else{
            M('Bbs_category')->where(array('cat_id'=>$cat_id))->setInc('cat_aricle_total');
            if($aBbs['auto_verify_post'] == 1){
                M('Bbs_category')->where(array('cat_id'=>$cat_id))->setInc('cat_aricle_num');
                $this->returnCodeOk(L_('发布成功'));
            }else{
                $con['village_id'] = $village_id;
                if($wxapp_own_village_id)
                    $con['property_id'] = $wxapp_own_village_id;
                M('House_village')->where($con)->setInc('bbs_aricle_reminder');
                $this->returnCodeOk(L_('发布成功'));
            }
        }
    }

    //	图片上传
    public function ajaxImgUpload() {

        $mulu=isset($_GET['ml']) ? trim($_GET['ml']):'group';
        $mulu=!empty($mulu) ? $mulu : 'group';
        $filename = trim($_POST['filename']);
        $img = $_POST[$filename];
        $img = str_replace('data:image/png;base64,', '', $img);
        $img = str_replace(' ', '+', $img);
        $imgdata = base64_decode($img);
        $rand_num = date('Ymd');
        $getupload_dir = "/upload/bbs/aricle_img/".$rand_num;
        $upload_dir = "." . $getupload_dir;
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $newfilename = $mulu.'_' . date('YmdHis').mt_rand(10,99). '.jpg';
        $save = file_put_contents($upload_dir . '/' . $newfilename, $imgdata);
        if ($save) {
            $arr['siteurl'] = $this->config['site_url'];
            $arr['imgurl'] = $getupload_dir . '/' . $newfilename;
            $this->returnCode(0,$arr);

        } else {
            $this->returnCode('30020004');
        }
    }

    public function image()
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => '上传的文件超过了 php.ini 中 upload_max_filesize 选项限制的值',
            UPLOAD_ERR_FORM_SIZE => '上传文件的大小超过了 HTML 表单中 MAX_FILE_SIZE 选项指定的值',
            UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败'
        ];
        if ($_FILES['imgFile']['error'] === UPLOAD_ERR_OK) {
            $image = D('Image')->handle(0, 'bbs/aricle_img', 2, array('size' => 10), false);
            if ($image['error']) {
                $this->returnCode(1001, [], $image['message']);
            } else {
                $imageUrl = replace_file_domain($image['url']['imgFile']);
                $imageUrl_path = $image['url']['imgFile'];
                $this->returnCode(0, ['url' => thumb_img($imageUrl, 200, 200, 'fill'),'imageUrl_path'=>$imageUrl_path, 'imageUrl'=>$imageUrl ]);
            }
        } else {
            $this->returnCode(1001, [], isset($errors[$_FILES['imgFile']['error']]) ? $errors[$_FILES['imgFile']['error']] : '上传失败');
        }
    }



    public function bbs_comment()
    {
        $aricle_id	=	I('aricle_id');
        $comment_fid	=	I('comment_fid',0);
        $comment_content	=	I('comment_content',0);
        $village_id	=	I('village_id');
        $village_type = I('village_type','house');
        $pigcms_id = I('pigcms_id','');

        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        if(empty($aricle_id)){

            $this->returnCode('20120043');
        }else if(empty($comment_content)){

            $this->returnCode('73000015');
        }
        $check_msg = D('House_village')->msgSecCheck($comment_content);
        if ($check_msg['errcode'] != 0) {
            fdump(date('Y-m-d H:i:s'),'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump('bbs_comment____'.__LINE__,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump($_GET,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump($_POST,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump($check_msg,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            $this->returnCodeError('内容含有违法违规内容');
        }
        $this->get_user_village_info($pigcms_id,$village_id,$this->_uid);

        $aBbs = D('Bbs')->isVillage($village_id,$village_type);
        $arr	=	array(
            'comment_fid'	=>	$comment_fid,
            'aricle_id'	=>	$aricle_id,
            'comment_content'	=>	$comment_content,
            'comment_status'	=>	$aBbs['auto_verify_reply'],
            'create_time'	=>	time(),
        );

        $arr['uid'] = $this->_uid;

        $sWite	=	D('Bbs')->bbsAricleCommentWite($arr);
        if($sWite){
            if($comment_fid > 0){
                $arr['comment']['aricle_id'] = $aricle_id;
                $arr['comment']['comment_content'] = $comment_content;
                $arr['comment']['comment_fid'] = $comment_fid;
                $arr['comment']['comment_id'] = 0;
                $arr['comment']['create_time'] = date('m-d H:i',time());
                $user	=	M('User')->field(array('uid','nickname','avatar','last_time'))->where(array('uid'=>$this->_uid))->find();
                if($user['avatar']){
                    $user['avatar'] = replace_file_domain($user['avatar']);
                }else{
                    $user['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                }
                $arr['comment']['uid']=$user;
            }else{
                $arr['comment']['aricle_id'] = $aricle_id;
                $arr['comment']['comment_content'] = $comment_content;
                $arr['comment']['comment_fid'] = $comment_fid;
                $arr['comment']['comment_id'] = 0;
                $arr['comment']['create_time'] = date('m-d H:i',time());
                $user	=	M('User')->field(array('uid','nickname','avatar','last_time'))->where(array('uid'=>$this->_uid))->find();
                if($user['avatar']){
                    $user['avatar'] = replace_file_domain($user['avatar']);
                }else{
                    $user['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                }

                $arr['comment']['uid']=$user;
            }

            if($aBbs['auto_verify_reply'] == 1){
                $this->returnCode(0,$arr);
            }else{
                $this->returnCode(0,$arr);
            }
        }else{
            $this->returnCode('40000012');
        }
    }

    //	点赞图片获取
    public function imgGet(){
        $img	=	array(
            'aricle_praise_default'	=>	$this->config['site_url'].'/tpl/Wap/default/static/bbs/img/zan1.png',
            'aricle_praise_click'	=>	$this->config['site_url'].'/tpl/Wap/default/static/bbs/img/zan2.png',
            'aricle_comment_default'=>	$this->config['site_url'].'/tpl/Wap/default/static/bbs/img/ping.png',
        );
        return	$img;
    }

    //	文章的连接格式化
    public function bbsAricleFormat($arr=array()){
        foreach($arr as $kk=>$vv){
            if($vv['aricle_img']){
                $aricle_img_arr = explode(';' , $vv['aricle_img']);
                $tmp_aricle_img = array();
                foreach($aricle_img_arr as $img){
                    if(!empty($img)){
                        $tmp_aricle_img[] = $this->config['site_url'].$img;
                    }
                }
                $arr[$kk]['aricle_img']	=	$tmp_aricle_img;
            }
            if($vv['uid']['avatar']){
                $arr[$kk]['uid']['avatar']	=	$vv['uid']['avatar'];
            }else{
                $arr[$kk]['uid']['avatar']	=	$this->config['site_url'].$this->urlTot;
            }
            if($vv['update_time']){
                $arr[$kk]['update_time']	=	date('m-d H:i',$arr[$kk]['update_time']);

            }

            if($vv['aricle_content']){

            }

            if($vv['address']){
                $arr[$kk]['address']	=	unserialize(html_entity_decode($vv['address']));
            }

            if($vv['exp_time'] <= time() && $vv['exp_time'] != 0){
                $arr[$kk]['exp_time']	=	'已结束';
            }else if($vv['exp_time'] == 0){
                $arr[$kk]['exp_time']	=	'';
            }else{
                $expTime	=	$vv['exp_time']-time();
                if($expTime >= 86400){
                    $arr[$kk]['exp_time']	=	'还剩'.floor($expTime/86400).'天';
                }else if($expTime >= 3600){
                    $arr[$kk]['exp_time']	=	'还剩'.intval($expTime/3600).'小时';
                }else if($expTime >= 60){
                    $arr[$kk]['exp_time']	=	'还剩'.intval($expTime/60).'分钟';
                }else if($expTime >= 0){
                    $arr[$kk]['exp_time']	=	'还剩'.intval($expTime).'秒';
                }
            }
            foreach($vv['img'] as $kkk=>$vvv){
                $arr[$kk]['img'][$kkk]['aricle_img']	=	$this->config['site_url'].$vvv['aricle_img'];
            }
        }
        return $arr;
    }



    public function bbsAricleFormatNew($arr=array()){
        foreach($arr as $kk=>$vv){
            if($vv['aricle_img']){
                $aricle_img_arr = explode(';' , $vv['aricle_img']);
                $tmp_aricle_img = array();
                // 预览需要的大图
                $previewimage = array();
                $preview_width = 900;
                $preview_height = 900;

                $img_num = count($aricle_img_arr);
                if (!$img_num) {
                    $img_num = 0;
                }
                if ($img_num <= 1) {
                    $fill = '';
                    $width = 400;
                    $height = 400;
                } else {
                    $fill = 'fill';
                    $width = 200;
                    $height = 200;
                }
                foreach($aricle_img_arr as $k=> $img){
                    if(!empty($img)){
                        $tmp_aricle_img[] = array(
                            'img_path'=>thumb_img($img, $width, $height, $fill),
                            'img_Id'=>$k,
                        );
                        $previewimage[] = thumb_img($img, $preview_width, $preview_height);
                    }
                }
                $arr[$kk]['img_num'] = $img_num;
                $arr[$kk]['aricle_imgs']	=	$tmp_aricle_img;
                $arr[$kk]['previewimage']	=	$previewimage;
            }
            if($vv['uid']['avatar']){
                $arr[$kk]['uid']['avatar']	=	$vv['uid']['avatar'];
            }else{
                $arr[$kk]['uid']['avatar']	=	C('config.site_url') . '/static/images/user_avatar.jpg';
            }
            if($vv['update_time']){
                $arr[$kk]['update_time']	=	date('m-d H:i',$arr[$kk]['update_time']);

            }

            if($vv['create_time']){
                $arr[$kk]['create_time']	=	date('m-d H:i',$arr[$kk]['create_time']);

            }

            if($vv['address']){
//                $arr[$kk]['address']	=	unserialize(html_entity_decode($vv['address']));
                if(strpos($vv['address'], 'a:') !== false && strpos($vv['address'], ':{s:') !== false){
                    //老数据
                    $arr[$kk]['address']	=	unserialize(html_entity_decode($vv['address']));//兼容之前的数据
                }else{
                    //新数据
                    $arr[$kk]['address']	=	$vv['address'];
                }
            }else{
                $arr[$kk]['address'] = "";
            }


        }
        return $arr;
    }


    public function message_new(){
        $my_list = array();
        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $pigcms_id	=	I('pigcms_id','');
        if(empty($pigcms_id)){
            $this->returnCode('20120004');
        }
        $village_id =   I('village_id','');
        if(empty($village_id)){
            $this->returnCode('30000001');
        }
        $now_user_info = $this->get_user_village_info($pigcms_id,$village_id,$this->_uid);
        $village_type = I('village_type','house');
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);

        $aBbsAricle	=	M('Bbs_aricle')->where(array('uid'=>$this->_uid,'aricle_status'=>1,'bbs_id'=>$aBbs['bbs_id']))->select();
        if($aBbsAricle) {
            $aricle = [];
            foreach ($aBbsAricle as $k => $value) {
                $aricle[] = $value['aricle_id'];
            }
        }
        $aricle_count = implode(',',$aricle);

        $sql = "(SELECT '".$this->config['site_url']."/static/images/house/zan.jpg' AS comment_content,uid,create_time,1 as type,aricle_id";
        $sql .= " FROM ".C('DB_PREFIX')."bbs_praise";
        $sql .= " WHERE create_time >".$now_user_info['message_time']." AND uid !=".$this->_uid." AND aricle_id IN (".$aricle_count.") ORDER BY create_time DESC)";
        $sql .= " UNION (SELECT comment_content,uid, create_time,2 as type,aricle_id";
        $sql .= " FROM ".C('DB_PREFIX') ."bbs_comment";
        $sql .= " WHERE create_time >".$now_user_info['message_time']." AND uid !=".$this->_uid." AND aricle_id IN (".$aricle_count.") ORDER BY create_time DESC)";
        $list = M()->query($sql);
        fdump($sql,'new_aricle',1);
        foreach($list as $k=>$v){
            if($v['aricle_id']){
                $bbs_aricle_info = M('bbs_aricle')->where(array('aricle_id'=>$v['aricle_id']))->find();
                if($bbs_aricle_info['aricle_img']){
                    $iamge = explode(';',$bbs_aricle_info['aricle_img']);
                    $aricle_img = file_domain().$iamge[0];
                }else{
                    $aricle_title = $bbs_aricle_info['aricle_title'];
                }
            }
            $user = M('User')->where(array('uid'=>$v['uid']))->find();

            $last_times = (time()-$v['create_time']);

            if($last_times >= 86400){
                // $time_status	=	floor($last_times/86400).'天前';
                $time_status	=	date('m-d H:i',$v['create_time']);
            }else if($last_times >= 3600){
                $time_status	=	intval($last_times/3600).'小时前';
            }else if($last_times >= 60){
                $time_status	=	intval($last_times/60).'分钟前';
            }else if($last_times >= 0){
                $time_status	=	'刚刚';
            }
            $my_list[]=array(
                'uid'=>$user['uid'],
                'nickname'=>$user['nickname'],
                'avatar'=>empty($user['avatar'])?C('config.site_url') . '/static/images/user_avatar.jpg':replace_file_domain($user['avatar']),
                'comment_content'=>$v['comment_content'],
                'type'=>$v['type'],
                'aricle_img'=>$aricle_img,
                'aricle_title'=>$aricle_title,
                'aricle_id'=>$v['aricle_id'],
                'time_status'=>$time_status
            );

        }
        //处理已读的
        $House_village_user_bindModel = D('House_village_user_bind');
        $House_village_user_bindModel->where(array('uid'=>$this->_uid,'pigcms_id'=>$pigcms_id,'village_id'=>$village_id))->data(array('message_time'=>time()))->save();

        $arr['my_list'] = $my_list;
        $this->returnCode(0,$arr);


    }


    public function message_new_test(){
        $my_list = array();
        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }

        $pigcms_id	=	I('pigcms_id','');
        if(empty($pigcms_id)){
            $this->returnCode('20120004');
        }
        $village_id =   I('village_id','');
        if(empty($village_id)){
            $this->returnCode('30000001');
        }
        $now_user_info = $this->get_user_village_info($pigcms_id,$village_id,$this->_uid);
        $village_type = I('village_type','house');
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);

        $aBbsAricle	=	M('Bbs_aricle')->where(array('uid'=>$this->_uid,'aricle_status'=>1,'bbs_id'=>$aBbs['bbs_id']))->select();
        if($aBbsAricle) {
            $aricle = [];
            foreach ($aBbsAricle as $k => $value) {
                $aricle[] = $value['aricle_id'];
            }
        }
        $aricle_count = implode(',',$aricle);
        $sql = "(SELECT '".$this->config['site_url']."/static/images/house/zan.jpg' AS comment_content,uid,create_time,1 as type";
        $sql .= " FROM ".C('DB_PREFIX')."bbs_praise";
        $sql .= " WHERE create_time >".$now_user_info['message_time']." AND uid !=".$this->_uid." AND aricle_id IN (".$aricle_count.") ORDER BY create_time DESC)";
        $sql .= " UNION (SELECT comment_content,uid, create_time,2 as type";
        $sql .= " FROM ".C('DB_PREFIX') ."bbs_comment";
        $sql .= " WHERE create_time >".$now_user_info['message_time']." AND uid !=".$this->_uid." AND aricle_id IN (".$aricle_count.") ORDER BY create_time DESC)";
        $list = M()->query($sql);
        fdump($sql,'new_aricle',1);
        foreach($list as $k=>$v){
            $user = M('User')->where(array('uid'=>$v['uid']))->find();

            $last_times = (time()-$v['create_time']);

            if($last_times >= 86400){
                // $time_status	=	floor($last_times/86400).'天前';
                $time_status	=	date('m-d H:i',$v['create_time']);
            }else if($last_times >= 3600){
                $time_status	=	intval($last_times/3600).'小时前';
            }else if($last_times >= 60){
                $time_status	=	intval($last_times/60).'分钟前';
            }else if($last_times >= 0){
                $time_status	=	'刚刚';
            }
            $my_list[]=array(
                'uid'=>$user['uid'],
                'nickname'=>$user['nickname'],
                'avatar'=>empty($user['avatar'])?C('config.site_url') . '/static/images/user_avatar.jpg':replace_file_domain($user['avatar']),
                'comment_content'=>$v['comment_content'],
                'type'=>$v['type'],
                'time_status'=>$time_status
            );

        }
        //处理已读的
        $House_village_user_bindModel = D('House_village_user_bind');
        $House_village_user_bindModel->where(array('uid'=>$this->_uid,'pigcms_id'=>$pigcms_id,'village_id'=>$village_id))->data(array('message_time'=>time()))->save();

        $arr['my_list'] = $my_list;
        $this->returnCode(0,$arr);


    }


    public function message_new_list(){
        $my_list = array();
        if(empty($this->_uid)){
            $this->returnCode('20000009');

        }
        $pigcms_id	=	I('pigcms_id','');
        if(empty($pigcms_id)){
            $this->returnCode('20120004');
        }
        $village_id =   I('village_id','');
        if(empty($village_id)){
            $this->returnCode('30000001');
        }
        $now_user_info = $this->get_user_village_info($pigcms_id,$village_id,$this->_uid);
        $where['a.uid'] = $this->_uid;
        $where['_string'] = " b.create_time > ".$now_user_info['message_time']." AND c.create_time > ".$now_user_info['message_time'];
        $dataList = M('Bbs_aricle')->field('a.*,b.*,c.*')->join('AS a left join ' . C('DB_PREFIX') . 'bbs_praise b on a.aricle_id =b.aricle_id left join ' . C('DB_PREFIX') . 'bbs_comment c ON c.aricle_id =a.aricle_id')
            ->where($where)->order('b.create_time DESC,c.create_time DESC')->select();
        foreach($dataList as $k=>$v){
            if($v['uid']){
                $user = M('User')->where(array('uid'=>$v['uid']))->find();

                $last_times = (time()-$v['create_time']);
                if($last_times >= 86400){
                    $time_status	=	floor($last_times/86400).'天前';
                }else if($last_times >= 3600){
                    $time_status	=	intval($last_times/3600).'小时前';
                }else if($last_times >= 60){
                    $time_status	=	intval($last_times/60).'分钟前';
                }else if($last_times >= 0){
                    $time_status	=	'刚刚';
                }

                $my_list[]=array(
                    'uid'=>$user['uid'],
                    'nickname'=>$user['nickname'],
                    'avatar'=>empty($user['avatar'])?C('config.site_url') . '/static/images/user_avatar.jpg':$user['avatar'],
                    'comment_status'=>$v['comment_status'],
                    'comment_content'=>$v['comment_content'],
                    'praise_id'=>$v['id'],
                    'praise_status'=>empty($v['id'])?0:1,
                    'create_time'=>$last_times,
                    'time_status'=>$time_status
                );
            }
        }
        $arr['my_list'] = $my_list;
        $this->returnCode(0,$arr);


    }



    private function bbs_category_test($village_id){
        $database_bbs = D('Bbs');
        $database_bbs_category = D('Bbs_category');

        $bbs_data['third_type'] = $bbs_where['third_type'] = 'house';
        $bbs_data['third_id'] = $bbs_where['third_id']  = $village_id + 0;
        $bbs_data['auto_verify_post'] = $bbs_where['auto_verify_post']   = 1;
        $bbs_data['auto_verify_reply'] = $bbs_where['auto_verify_reply']   = 1;
        $bbs_data['index_name'] = $bbs_where['index_name'] = '全部';

        $bbs_info = $database_bbs->where($bbs_where)->order('bbs_id desc')->find();

        if(!$bbs_info){
            $insert_id = $database_bbs->data($bbs_data)->add();
        }else{
            $insert_id = $bbs_info['bbs_id'];
        }


        if($insert_id){
            $bbs_cat_data['bbs_id'] = $insert_id;
            $count = $database_bbs_category->where($bbs_cat_data)->count();
            if($count >= 6){
                return false;
            }
            $bbs_cat_data['cat_status'] = 1;
            $bbs_cat_data['cat_aricle_total'] = 0;
            $bbs_cat_data['cat_aricle_num'] = 0;
            $bbs_cat_data['cat_order'] = 0;
            $bbs_cat_data['add_time'] = $bbs_cat_data['last_time'] = time();

            $bbs_cat_data['cat_name'] = '邻里乐园';
            $bbs_cat_data['cat_logo'] = '/tpl/Wap/pure/static/img/jiaoliu.png';
            $database_bbs_category->data($bbs_cat_data)->add();

            $bbs_cat_data['cat_name'] = '活动部落';
            $bbs_cat_data['cat_logo'] = '/tpl/Wap/pure/static/img/news.png';
            $database_bbs_category->data($bbs_cat_data)->add();

            $bbs_cat_data['cat_name'] = '二手闲置';
            $bbs_cat_data['cat_logo'] = '/tpl/Wap/pure/static/img/ershou.png';
            $database_bbs_category->data($bbs_cat_data)->add();
            $bbs_cat_data['cat_name'] = '便民生活';
            $bbs_cat_data['cat_logo'] = '/tpl/Wap/pure/static/img/bianmin.png';
            $database_bbs_category->data($bbs_cat_data)->add();
            $bbs_cat_data['cat_name'] = '美食美刻';
            $bbs_cat_data['cat_logo'] = '/tpl/Wap/pure/static/img/food.png';
            $database_bbs_category->data($bbs_cat_data)->add();
            $bbs_cat_data['cat_name'] = '宠物之家';
            $bbs_cat_data['cat_logo'] = '/tpl/Wap/pure/static/img/chongwu.png';
            $database_bbs_category->data($bbs_cat_data)->add();

        }
    }

	public function get_village_info()
    {
        $now_village = D('House_village')->get_one($_POST['village_id']);
        if (empty($now_village)) {
            $this->returnCodeOk([]);
//            $this->returnCode('20120001');
        }
		$this->returnCodeOk($now_village);
    }

    private function get_village($village_id)
    {
        $now_village = D('House_village')->get_one($village_id);
        if (empty($now_village)) {
            $this->returnCodeOk([]);
//            $this->returnCode('20120001');
        }
        return $now_village;
    }

    private function house_service_test($village_id)
    {
        $database_house_service_category = D('House_service_category');

        $service_category['village_id'] = $service_where['village_id'] = $village_id + 0;
        $service_category['cat_name'] = $service_where['cat_name'] = '品质生活';
        $service_category['status'] = $service_category['is_test'] = $service_where['is_test'] = 1;

        $service_info = $database_house_service_category->where($service_where)->order('id desc')->find();
        if (!$service_info) {
            $insert_id = $database_house_service_category->data($service_category)->add();
        } else {
            $insert_id = $service_info['id'];
        }

        $service_son_category['add_time'] = time();
        $service_son_category['parent_id'] = $insert_id;
        $service_son_category['village_id'] = $village_id + 0;
        $service_son_category['status'] = $service_son_category['is_test'] = 1;
        if ($insert_id) {
            $service_son_category_condition['parent_id'] = $insert_id;
            $count = $database_house_service_category->where($service_son_category_condition)->count();
            if ($count >= 3) {
                return false;
            }

            $service_son_category['cat_name'] = '社区账单';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/zhangdan.png';
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '访客通行';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/fangke.png';
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '我的房屋';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/my_house.png';
            $database_house_service_category->data($service_son_category)->add();

            /* $service_son_category['cat_name'] = '疏通';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/shutong.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /* $service_son_category['cat_name'] = '生活缴费';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/fee2.png';
            $database_house_service_category->data($service_son_category)->add(); */


            /* $service_son_category['cat_name'] = '社区用车';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/car.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /* $service_son_category['cat_name'] = '门禁钥匙';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/key.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /*$service_son_category['cat_name'] = '快递收送';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/kauidi.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /* $service_son_category['cat_name'] = '挂画服务';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/guahua.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /* $service_son_category['cat_name'] = '更换高压软管';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/ruanguan.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /* $service_son_category['cat_name'] = '更换灯泡';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/dengpao.png';
            $database_house_service_category->data($service_son_category)->add(); */

            /* $service_son_category['cat_name'] = '报事报修';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/baoxiu.png';
            $database_house_service_category->data($service_son_category)->add(); */
        }

        $service_category['cat_name'] = $service_where['cat_name'] = '便民服务';
        $service_info = $database_house_service_category->where($service_where)->order('id desc')->find();

        if (!$service_info) {
            $insert_id = $database_house_service_category->data($service_category)->add();
        } else {
            $insert_id = $service_info['id'];
        }

        if ($insert_id) {
            $service_son_category_condition['parent_id'] = $service_son_category['parent_id'] = $insert_id;
            $count = $database_house_service_category->where($service_son_category_condition)->count();
            if ($count >= 3) {
                return false;
            }

            /* 			$service_son_category['cat_name'] = '更换高压软管';
                        $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/ruanguan.png';
                        $database_house_service_category->data($service_son_category)->add();

                        $service_son_category['cat_name'] = '手机维修';
                        $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/mobile.png';
                        $database_house_service_category->data($service_son_category)->add();

                        $service_son_category['cat_name'] = '房屋维修';
                        $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/repair.png';
                        $database_house_service_category->data($service_son_category)->add();

                        $service_son_category['cat_name'] = '家庭保洁';
                        $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/clear.png';
                        $database_house_service_category->data($service_son_category)->add(); */


            $service_son_category['cat_name'] = '快递收送';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/kauidi.png';
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '社区用车';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/car.png';
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '生活缴费';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/fee2.png';
            $database_house_service_category->data($service_son_category)->add();
        }

        $service_category['cat_name'] = $service_where['cat_name'] = '物业服务';
        $service_info = $database_house_service_category->where($service_where)->order('id desc')->find();

        if (!$service_info) {
            $insert_id = $database_house_service_category->data($service_category)->add();
        } else {
            $insert_id = $service_info['id'];
        }


        if ($insert_id) {
            $service_son_category_condition['parent_id'] = $service_son_category['parent_id'] = $insert_id;
            $count = $database_house_service_category->where($service_son_category_condition)->count();
            if ($count >= 3) {
                return false;
            }

            $service_son_category['cat_name'] = '周边预约';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/appoint.png';
            $service_son_category['cat_url'] = U('House/village_appointlist', array('village_id' => $village_id + 0));
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '周边团购';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/group.png';
            $service_son_category['cat_url'] = U('House/village_grouplist', array('village_id' => $village_id + 0));
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '周边餐饮';
            $service_son_category['cat_img'] = '/tpl/Wap/pure/static/images/kd.png';
            $service_son_category['cat_url'] = U('House/village_meallist', array('village_id' => ($village_id + 0) . "#cat-all"));
            $database_house_service_category->data($service_son_category)->add();
        }
    }


    private function house_service_test_new($village_id)
    {
        $database_house_service_category = D('House_service_category');
        $base_url = D('House_village')->base_url;
        $service_category['village_id'] = $service_where['village_id'] = $village_id + 0;
        $service_category['cat_name'] = $service_where['cat_name'] = '社区服务';
        $service_category['status'] = $service_category['is_test'] = $service_where['is_test'] = 1;

        $service_info = $database_house_service_category->where($service_where)->order('id desc')->find();
        if (!$service_info) {
            $insert_id = $database_house_service_category->data($service_category)->add();
        } else {
            $insert_id = $service_info['id'];
        }
        //处理我的应用
        $application_arr = D('Application_list')->get_application_all_auth($village_id);

        $service_son_category['add_time'] = time();
        $service_son_category['parent_id'] = $insert_id;
        $service_son_category['village_id'] = $village_id + 0;
        $service_son_category['status'] = $service_son_category['is_test'] = 1;
        if ($insert_id) {
            $service_son_category_condition['parent_id'] = $insert_id;
            $count = $database_house_service_category->where($service_son_category_condition)->count();
            if ($count >= 7) {
                return false;
            }

            $service_son_category['cat_name'] = '预存物业费';
            $service_son_category['cat_img'] = '/static/images/house/property.png';
            $service_son_category['cat_url'] = $this->config['site_url'] .$base_url. 'pages/village/my/lifepayment?village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

//            $service_son_category['cat_name'] = '更多缴费';
//            $service_son_category['cat_img'] = '/static/images/house/jiaofei.png';//jiaofei
//            $service_son_category['cat_url'] = $this->config['site_url'] .'/wap.php?g=Wap&c=House&a=village_my_pay&village_id='.$village_id;
//            $database_house_service_category->data($service_son_category)->add();

            if(in_array('19',$application_arr)){
                $service_son_category['cat_name'] = '投诉建议';
                $service_son_category['cat_img'] = '/static/images/house/feeback.png';
                $service_son_category['cat_url'] = $this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=3&title='.urlencode('投诉建议').'&village_id=' . $village_id;
                $database_house_service_category->data($service_son_category)->add();
            }

            if(in_array('16',$application_arr)){
                $service_son_category['cat_name'] = '物业报修';
                $service_son_category['cat_img'] = '/static/images/house/wybx.png';
                $service_son_category['cat_url'] = $this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=1&title='.urlencode('物业报修').'&village_id=' . $village_id;
                $database_house_service_category->data($service_son_category)->add();
            }


            $service_son_category['cat_name'] = '公告通知';
            $service_son_category['cat_img'] = '/static/images/house/ggtz.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=village_newslist&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

            if(in_array('18',$application_arr)){
                $service_son_category['cat_name'] = '水电煤上报';//
                $service_son_category['cat_img'] = '/static/images/house/jtcf.png';
                $service_son_category['cat_url'] = $this->config['site_url'].$base_url.'pages/village/my/waterReportlist?type=2&title='.urlencode('水电煤上报').'&village_id=' . $village_id;
                $database_house_service_category->data($service_son_category)->add();
            }


            $service_son_category['cat_name'] = '自主缴费';//
            $service_son_category['cat_img'] = '/static/images/house/custom2.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=village_pay&type=gas&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '常用电话';
            $service_son_category['cat_img'] = '/static/images/house/cydh.png';
//            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=Housephone&a=index&village_id=' . $village_id;
            $service_son_category['cat_url'] = $this->config['site_url'] . $base_url . 'pages/village/commonly_used/house_phone?village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();
        }

        $service_category['cat_name'] = $service_where['cat_name'] = '便捷生活';
        $service_info = $database_house_service_category->where($service_where)->order('id desc')->find();

        if (!$service_info) {
            $insert_id = $database_house_service_category->data($service_category)->add();
        } else {
            $insert_id = $service_info['id'];
        }

        if ($insert_id) {
            $service_son_category_condition['parent_id'] = $service_son_category['parent_id'] = $insert_id;
            $count = $database_house_service_category->where($service_son_category_condition)->count();
            if ($count >= 6) {
                return false;
            }

            $service_son_category['cat_name'] = '社区拼车';
            $service_son_category['cat_img'] = '/static/images/house/sqpc.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=Ride&a=ride_list&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

            if(in_array('14',$application_arr)){
                $service_son_category['cat_name'] = '快递代收';
                $service_son_category['cat_img'] = '/static/images/house/ems.png';
                $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=Library&a=express_service_list&village_id=' . $village_id;
                $database_house_service_category->data($service_son_category)->add();
            }

            if(in_array('28',$application_arr)){
                $service_son_category['cat_name'] = '访客登记';
                $service_son_category['cat_img'] = '/static/images/house/my_visitor.png';
                $service_son_category['cat_url'] = $this->config['site_url'].$base_url.'pages/village/my/visitorRegistration?village_id=' . $village_id;
                $database_house_service_category->data($service_son_category)->add();
            }


            $service_son_category['cat_name'] = '访客通行';
            $service_son_category['cat_img'] = '/static/images/house/fangke.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=Library&a=visitor_list_open&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '便捷顺风车';
            $service_son_category['cat_img'] = '/static/images/house/bjsfc.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=Ride&a=ride_list&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

//            $service_son_category['cat_name'] = '快递代发';
//            $service_son_category['cat_img'] = '/static/images/house/kddf.png';
//            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=Library&a=express_send_list&village_id=' . $village_id;
//            $database_house_service_category->data($service_son_category)->add();
        }


        $service_category['cat_name'] = $service_where['cat_name'] = '周边美食';
        $service_info = $database_house_service_category->where($service_where)->order('id desc')->find();

        if (!$service_info) {
            $insert_id = $database_house_service_category->data($service_category)->add();
        } else {
            $insert_id = $service_info['id'];
        }


        if ($insert_id) {
            $service_son_category_condition['parent_id'] = $service_son_category['parent_id'] = $insert_id;
            $count = $database_house_service_category->where($service_son_category_condition)->count();
            if ($count >= 3) {
                return false;
            }

            $service_son_category['cat_name'] = '中式快餐';
            $service_son_category['cat_img'] = '/static/images/house/zskc.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=village_grouplist&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '烧烤夜市';
            $service_son_category['cat_img'] = '/static/images/house/skys.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=village_meallist&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();

            $service_son_category['cat_name'] = '品茶饮料';
            $service_son_category['cat_img'] = '/static/images/house/pcyl.png';
            $service_son_category['cat_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=shop&village_id=' . $village_id;
            $database_house_service_category->data($service_son_category)->add();
        }
    }


    public function bbsAricleInfoFormat($arr = array())
    {
        $urlTot = '/static/images/user_avatar.jpg';
        if ($arr['aricle_img']) {
            $aricle_img_arr = explode(';', $arr['aricle_img']);
            $tmp_aricle_img = array();
            foreach ($aricle_img_arr as $img) {
                $tmp_aricle_img[] = $this->config['site_url'] . $img;
            }
            $arr['aricle_img'] = $tmp_aricle_img;
        } else {
            $arr['aricle_img'] = array();
        }
        if ($arr['uid']['avatar']) {
            $arr['uid']['avatar'] = $arr['uid']['avatar'];
        } else {
            $arr['uid']['avatar'] = $this->config['site_url'] . $urlTot;
        }
        if ($arr['update_time']) {
            $arr['update_time'] = date('m-d', $arr['update_time']);
        }

        if ($arr['address']) {
            $adress_bak = unserialize(html_entity_decode($arr['address']));
            $adress = $adress_bak['city'] . '-' . $adress_bak['district'];
            $arr['address'] = $adress;
        }

        if ($arr['exp_time'] <= time() && $arr['exp_time'] != 0) {
            $arr['exp_time'] = L_('已结束');
        } else if ($arr['exp_time'] == 0) {
            $arr['exp_time'] = '';
        } else {
            $expTime = $arr['exp_time'] - time();
            if ($expTime >= 86400) {
                $arr['exp_time'] = L_('还剩X1天', floor($expTime / 86400));
            } else if ($expTime >= 3600) {
                $arr['exp_time'] = L_('还剩X1小时', intval($expTime / 3600));
            } else if ($expTime >= 60) {
                $arr['exp_time'] = L_('还剩X1分钟', intval($expTime / 60));
            } else if ($expTime >= 0) {
                $arr['exp_time'] = L_('还剩X1秒', intval($expTime));
            }
        }
        foreach ($arr['img'] as $kkk => $vvv) {
            $arr['img'][$kkk]['aricle_img'] = $this->config['site_url'] . $vvv['aricle_img'];
        }
        return $arr;
    }

    public function village_newslist()
    {
        $village_id = I('village_id');
        $cat_id = I('cat_id', 0);
        $now_village = $this->get_village($village_id);
        $arr = [];$news_id=false;
        $category_list = D('House_village_news_category')->get_limit_list($now_village['village_id']);
        if ($category_list) {

            $arr['category_list'] = $category_list;

            array_unshift($arr['category_list'],['cat_name'=>'平台通知','cat_id'=>'_99']);

            $cat_id = $cat_id ? $cat_id : '_99';

            // 处理下
            $pigcms_id = I('pigcms_id');
            if ($pigcms_id>0) {
                $where['village_id'] = $village_id;
                $where['pigcms_id'] = $pigcms_id;
//                $floor_id = M('House_village_user_bind')->where($where)->getField('floor_id');
                $bind_village_list = M('House_village_user_bind')->where($where)->find();

                /**
                 * todo 查询当前用户所在通知房间的数据
                 */
                $village_news_notice_where['_string']=' ( type = 1 AND room_id = '.$bind_village_list['vacancy_id'].' ) OR (type = 0 AND village_id = '.$village_id.')';
                $news_notice=D('House_village_news_notice')->where($village_news_notice_where)->getField('news_id',true);
                if($news_notice){
                    $news_id=array_values(array_unique($news_notice));
                }
            }else{
                //todo 平台新闻查询
                $news_notice=D('House_village_news_notice')->where(['village_id'=>$village_id,'type'=>0])->getField('news_id',true);
                if($news_notice){
                    $news_id=array_values(array_unique($news_notice));
                }
            }
            $floor_id = 0;
            $news_list = D('House_village_news')->get_list_by_cid($cat_id, $floor_id,$news_id);
            foreach ($news_list as $k => &$v) {
                $v['add_time'] = date('m-d H:i', $v['add_time']);
            }

            $arr['news_list'] = $news_list;
            $this->returnCode(0, $arr);
        } else {
            $arr['news_list'] = [];
            $this->returnCode(0, $arr);
        }
    }

    public function village_news()
    {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $news_id = I('news_id');
        if (empty($news_id)) {
            $this->returnCode('71000020');
        }
        $page = I('page', 1);
        $arr = [];
        $now_news = D('House_village_news')->get_one_new($news_id, '');
//        $now_news = D('House_village_news')->get_one_new($news_id, $village_id);
        //$now_news['content'] = strip_tags(htmlspecialchars_decode($now_news['content']));
        M('House_village_news')->where(array('news_id' => $news_id))->setInc('read_sum');
        if ($now_news) {
//            $condition['village_id'] = $village_id;
//            $is_check =  D('House_village_config')->where($condition)->getField('village_news_is_need_check');
            $news_reply = M('House_village_news_reply')->where(array('news_id' => $news_id,'status'=>1))->page($page, 12)->select();
            if ($news_reply) {
                $news_reply_list = [];
                foreach ($news_reply as $item) {
                    $user = D('User')->field(array('nickname', 'avatar'))->where(array('uid' => $item['uid']))->find();
                    if ($user['nickname']) {
                        $list['nickname'] = $user['nickname'];
                    } else {
                        $list['nickname'] = '';
                    }
                    if ($user['avatar']) {
                        $list['avatar'] = replace_file_domain($user['avatar']);
                    } else {
                        $list['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                    }
                    $list['content'] = htmlspecialchars_decode($item['content']);
                    $news_reply_list[] = $list;

                }
                $now_news['news_reply_list'] = $news_reply_list;
            } else {
                $now_news['news_reply_list'] = [];
            }

        }
        if (empty($now_news)) {
            $arr['now_news'] = [];
        } else {
            $now_news['content'] = replace_file_domain_content_img(htmlspecialchars_decode($now_news['content']));
            $now_news['add_time'] = date('m-d H:i', $now_news['add_time']);
            $arr['now_news'] = $now_news;

        }
        $this->returnCode(0, $arr);
    }

    public function add_new()
    {
        $news_id = intval($_POST['news_id']);
        if (empty($news_id)) {
            $this->returnCode('71000020');
        }
        $content = trim($_POST['content']);
        if (empty($content)) {
            $this->returnCode('20070002');
        }
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $check_msg = D('House_village')->msgSecCheck($content);
        if ($check_msg['errcode'] != 0) {
            fdump(date('Y-m-d H:i:s'),'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump('add_new____'.__LINE__,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump($_GET,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump($_POST,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            fdump($check_msg,'api/log/'.date('Ymd').'/msgSecCheck_err_log',true);
            $this->returnCodeError('内容含有违法违规内容');
        }
        $data = [];
        $village_news=D('House_village_news')->where(['news_id'=>$news_id])->find();
        if(!$village_news){
            $this->returnCode('10100101');
        }
        //todo 平台小区新闻评论开关判断
        if($village_news['type'] == 1){
            $now_config = D('House_village_config')->where(['village_id' => $village_id])->find();
            if($now_config['village_news_is_need_check'] == 1){
                $data['status'] = 0;
            }else{
                $data['status'] = 1;
            }
        }else{
            $is_check=D('config')->where(['name'=>'house_news_comment_open'])->getField('value');
            if($is_check == 1){
                $data['status'] = 0;
            }else{
                $data['status'] = 1;
            }
        }


        $data['uid'] = $this->_uid;
        $data['village_id'] = $village_id;
        $data['news_id'] = $news_id;
        $data['content'] = $content;
        $data['add_time'] = time();
        $data['is_read'] = 0;
        $news_reply = M('House_village_news_reply')->data($data)->add();
        if (empty($news_reply)) {
            $this->returnCode('10100101');
        } else {
            $arr = [];
            if ($data['status'] == 1) {
                $user = D('User')->field(array('nickname', 'avatar'))->where(array('uid' => $this->_uid))->find();
                if ($user['nickname']) {
                    $arr['nickname'] = $user['nickname'];
                } else {
                    $arr['nickname'] = '';
                }
                if ($user['avatar']) {
                    $arr['avatar'] = replace_file_domain($user['avatar']);
                } else {
                    $arr['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                }
                $arr['content'] = $content;
                $arr['is_check'] = false;
            }else{
                $arr['is_check'] = true;
            }
            $this->returnCode(0, $arr);
        }
    }


    public function village_my_utilitieslists_new()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        if (empty(I('type'))) {
            $this->returnCode('20090211');
        }
        $arr = [];
        $repair_list = D('House_village_repair_list')->field(true)->where(array('bind_id' => $pigcms_id, 'village_id' => $village_id, 'type' => I('type')))->order('`pigcms_id` DESC')->select();
        if(I('type') == 1){
            $statusDesc = array('未受理', '物业已受理', '维修员已受理', '维修员已处理', '业主已评价');
        }elseif(I('type') == 2){
            $statusDesc = array('未受理', '物业已受理', '客服专员已受理', '客服专员已处理', '业主已评价');
        }elseif(I('type') == 3){
            $statusDesc = array('未受理', '物业已受理', '客服专员已受理', '客服专员已处理', '业主已评价');
        }

        if ($statusDesc) {
            foreach ($repair_list as $k => $v) {
                $list['time'] = date('Y-m-d H:i', $v['time']);
                $list['content'] = $v['content'];
                $list['id'] = $v['pigcms_id'];
                $list['status'] = $v['status'];
                $list['statusDesc'] = $statusDesc[$v['status']];
                $arr['repair_list'][] = $list;
            }
        } else {
            $arr['repair_list'] = [];
        }
        $this->returnCode(0, $arr);
    }


    //todo 获取在线报修一级分类
    public function get_repair_classify(){
        $village_id = I('village_id', 0, 'intval');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $where=[
            'village_id'=>$village_id,
            'del_time'=>0,
            'status'=>1
        ];
        $field='id,cate_name as name,type';
        $order='sort desc,id desc';
        $list= D('House_village_repair_classify')->get_repair_classify($where,$field,$order);
        $this->returnCode(0, $list);
    }

    //todo 获取在线报修二级分类
    public function get_repair_two_cate(){
        $classify_id = I('classify_id','');
        $village_id = I('village_id', '');
        if (empty($village_id) || empty($classify_id)) {
            $this->returnCode('30000001');
        }
        $count_where['village_id'] = $where['village_id'] = $village_id;
        $count_where['type'] = $where['type'] = 1;//在线维修
        $count_where['status'] = $where['status'] = 1;//正常
        $where['parent_id'] = 0;//正常
        $count_where['classify_id'] = $where['classify_id'] = $classify_id;
        $cat_list = M('House_village_repair_cate')->where($where)->select();
        $count_where['parent_id'] = array('not in','0');
//        $cat_list_count = M('House_village_repair_cate')->where($count_where)->count();
        if($cat_list){
            foreach($cat_list as $key=>&$value){
                $value['label'] = $value['cate_name'];
                $value['value'] = $value['id'];
                $s_cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('parent_id'=>$value['id'],'status'=>1))->select();
                if($s_cate){
                    $value['children'] = $s_cate;
                }else{
                    $cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('id'=>$value['id'],'status'=>1))->select();
                    /*foreach($cate as &$v){
                        $v['id'] = 0;
                    }*/
                    $value['children'] = $cate;
                }
            }
            $arr['cate_list'] = $cat_list;
        }else{
            $arr['cate_list'] = [];
        }
        $now_house = D('House_village')->where(array('village_id'=>$village_id))->getField('repair_config');
        if($now_house == 1){
            $arr['repair_config'] = '在线报修可能存在收费';
        }else{
            $arr['repair_config'] = '';
        }
        $this->returnCode(0, $arr);
    }

    //在线报修分类
    public function get_repair_cate()
    {
        $repair_type = I('repair_type');//维修类型
//        if(empty($repair_type)){
//            $this->returnCode('20090251');
//        }
        if(empty($repair_type)){//投诉建议
            $village_id = I('village_id', '');
            if (empty($village_id)) {
                $this->returnCode('30000001');
            }
            $count_where['village_id'] = $where['village_id'] = $village_id;
            $count_where['type'] = $where['type'] = 3;//
            $count_where['status'] = $where['status'] = 1;//正常
            $where['parent_id'] = 0;//正常
            // $count_where['cate_status'] = $where['cate_status'] = $repair_type;
            $cat_list = M('House_village_repair_cate')->where($where)->select();
            $count_where['parent_id'] = array('not in','0');
            $cat_list_count = M('House_village_repair_cate')->where($count_where)->count();

            if($cat_list && $cat_list_count){
                foreach($cat_list as $key=>&$value){
                    $value['label'] = $value['cate_name'];
                    $value['value'] = $value['id'];
                    $s_cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('parent_id'=>$value['id']))->select();
                    if($s_cate){
                        $value['children'] = $s_cate;
                    }else{
                        $cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('id'=>$value['id']))->select();
                        foreach($cate as &$v){
                            $v['id'] = 0;
                        }
                        $value['children'] = $cate;
                    }
                }
                $arr['cate_list'] = $cat_list;
            }elseif($cat_list){
                foreach($cat_list as $key=>&$value){
                    $value['children'] = [];
                }
                $arr['cate_list'] = $cat_list;
            }else{
                $arr['cate_list'] = [];
            }
            $this->returnCode(0, $arr);
        }else{
            $village_id = I('village_id', '');
            if (empty($village_id)) {
                $this->returnCode('30000001');
            }
            $count_where['village_id'] = $where['village_id'] = $village_id;
            $count_where['type'] = $where['type'] = 1;//在线维修
            $count_where['status'] = $where['status'] = 1;//正常
            $where['parent_id'] = 0;//正常
            $count_where['cate_status'] = $where['cate_status'] = $repair_type;
            $cat_list = M('House_village_repair_cate')->where($where)->select();
            $count_where['parent_id'] = array('not in','0');
            $cat_list_count = M('House_village_repair_cate')->where($count_where)->count();
//var_dump(M('House_village_repair_cate')->_sql());
            if($cat_list && $cat_list_count){
                foreach($cat_list as $key=>&$value){
                    $value['label'] = $value['cate_name'];
                    $value['value'] = $value['id'];
                    $s_cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('parent_id'=>$value['id']))->select();
                    if($s_cate){
                        $value['children'] = $s_cate;
                    }else{
                        $cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('id'=>$value['id']))->select();
                        foreach($cate as &$v){
                            $v['id'] = 0;
                        }
                        $value['children'] = $cate;
                    }
                }
                $arr['cate_list'] = $cat_list;
            }elseif($cat_list){
                foreach($cat_list as $key=>&$value){
                    $value['children'] = [];
                }
                $arr['cate_list'] = $cat_list;
            }else{
                $arr['cate_list'] = [];
            }
            $now_house = D('House_village')->where(array('village_id'=>$village_id))->find();
            if($now_house['repair_config'] == 1){
                $arr['repair_config'] = '在线报修可能存在收费';
            }else{
                $arr['repair_config'] = '';
            }
            $this->returnCode(0, $arr);
        }


    }

    //在线报修分类
    public function get_suggest_cate()
    {
        //$repair_type = I('repair_type', '2');//维修类型
//        if(empty($repair_type)){
//            $this->returnCode('20090251');
//        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $count_where['village_id'] = $where['village_id'] = $village_id;
        $count_where['type'] = $where['type'] = 3;//
        $count_where['status'] = $where['status'] = 1;//正常
        $where['parent_id'] = 0;//正常
        // $count_where['cate_status'] = $where['cate_status'] = $repair_type;
        $cat_list = M('House_village_repair_cate')->where($where)->select();
        $count_where['parent_id'] = array('not in','0');
        $cat_list_count = M('House_village_repair_cate')->where($count_where)->count();

        if($cat_list && $cat_list_count){
            foreach($cat_list as $key=>&$value){
                $value['label'] = $value['cate_name'];
                $value['value'] = $value['id'];
                $s_cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('parent_id'=>$value['id']))->select();
                if($s_cate){
                    $value['children'] = $s_cate;
                }else{
                    $cate = M('House_village_repair_cate')->field('*,id, id as value, cate_name as label')->where(array('id'=>$value['id']))->select();
                    foreach($cate as &$v){
                        $v['id'] = 0;
                    }
                    $value['children'] = $cate;
                }
            }
            $arr['cate_list'] = $cat_list;
        }elseif($cat_list){
            foreach($cat_list as $key=>&$value){
                $value['children'] = [];
            }
            $arr['cate_list'] = $cat_list;
        }else{
            $arr['cate_list'] = [];
        }
        $this->returnCode(0, $arr);
    }


    public function village_my_utilities_detail_new()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        if (empty(I('id'))) {
            $this->returnCode('20090208');
        }
        $repair_detail = D('House_village_repair_list')->field(true)->where(array('pigcms_id' => I('id')))->find();
        if (empty($repair_detail)) {
            $this->returnCode('20090210');
        }
        $arr = [];
        if ($repair_detail['wid']) $this->worker($repair_detail['wid']);

        if ($repair_detail['pic']) {
            $repair_detail['picArr'] = explode('|', $repair_detail['pic']);
            foreach ($repair_detail['picArr'] as $k1 => &$v1) {
                if (substr($v1, 1, 6) == 'upload') {
                    $v1 = file_domain() . $v1;
                } else {
                    //                    $v1 = file_domain() . '/upload/house/' . $v1; //2020/07/30 前段bug  不显示  修改
                    $v1 = file_domain() . '/upload/activity/' . $v1;
                }

            }
        }
        if ($repair_detail['reply_pic']) {
            $repair_detail['reply_picArr'] = explode('|', $repair_detail['reply_pic']);
            foreach ($repair_detail['reply_picArr'] as $k1 => &$v1) {
                if (substr($v1, 1, 6) == 'upload') {
                    $v1 = file_domain() . $v1;
                } else {
                    $v1 = file_domain() . '/upload/worker/' . $v1;
                }

            }
        }
        if ($repair_detail['comment_pic']) {
            $repair_detail['comment_picArr'] = explode('|', $repair_detail['comment_pic']);
            foreach ($repair_detail['comment_picArr'] as $k1 => &$v1) {
                if (substr($v1, 1, 6) == 'upload') {
                    $v1 = file_domain() . $v1;
                } else {
                    $v1 = file_domain() . '/upload/house/' . $v1;
                }

            }
        }
        $follow_list_data = M('House_village_repair_follow')->where(array('village_id'=>$village_id,'repair_id'=>I('id')))->select();

        if($follow_list_data){

            $follow_list = [];
            foreach($follow_list_data as $k=>$v){
                $follow_list[] = array(
                    'add_time'=>date('Y-m-d H:i:s',$v['time']),
                    'content' =>$v['content'],
                );
            }

            //$arr['follow_list'] = $follow_list;
        }else{
            // $arr['follow_list'] = [];
        }
        $logs = D('House_village_repair_log')->field(true)->where(array('repair_id' => $repair_detail['pigcms_id']))->order('status desc')->select();
        foreach ($logs as $log) {
            $repair_detail['status_time_' . $log['status']] = $log['dateline'];
        }
        //$statusDesc = array('任务提交成功', '任务指派成功', '工作人员已受理', '工作人员已处理', '业主已评论');
        $statusDesc = array('任务提交成功', '任务指派成功', '工作人员已受理','工作人员跟进内容', '工作人员已处理', '业主已评论');
        foreach ($logs as $k => &$v) {
            $v['dateline'] = date('Y-m-d H:i', $v['dateline']);
            if($v['status'] == 3){
                $v['statusDesc'] = '工作人员已处理';
            }elseif($v['status'] == 4){
                $v['statusDesc'] = '业主已评论';
            }else{
                $v['statusDesc'] = $statusDesc[$v['status']];
            }
            if ($v['status'] == 0) {
                $v['content'] = $repair_detail['content'];
                if ($repair_detail['pic']) {
                    $v['picArr'] = $repair_detail['picArr'];
                } else {
                    $v['picArr'] = '';
                }
            } elseif ($v['status'] == 1) {
                $v['content'] = '';
            } elseif ($v['status'] == 2) {
                $v['content'] = $repair_detail['msg'];
            } elseif ($v['status'] == 3) {
                $v['content'] = $repair_detail['reply_content'];
                if ($repair_detail['reply_pic']) {
                    $v['picArr'] = $repair_detail['reply_picArr'];
                } else {
                    $v['picArr'] = '';
                }

            } elseif ($v['status'] == 4) {
                $v['content'] = $repair_detail['comment'];
                if ($repair_detail['comment_pic']) {
                    $v['picArr'] = $repair_detail['comment_picArr'];
                } else {
                    $v['picArr'] = '';
                }
                $v['score'] = $repair_detail['score'];
            }
        }
        if($follow_list){
            $follow_array[] = array(
                'status'=>"99",
                'statusDesc'=>'工作人员跟进内容',
                'follow_list'=>$follow_list,
            );
            if($repair_detail['status'] == 2){
                array_splice($logs, 0, 0, $follow_array);
            }elseif($repair_detail['status'] == 3){
                array_splice($logs, 1, 0, $follow_array);
            }

        }
        $arr['repair_status'] = $repair_detail['status'];
        $arr['repair_id'] = $repair_detail['pigcms_id'];
        $arr['logs'] = $logs;
        $this->returnCode(0, $arr);

    }

    public function village_comment_new()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $id = I('id');
        if (empty($id)) {
            $this->returnCode('20090208');
        }

        $repair_detail = D('House_village_repair_list')->field(true)->where(array('pigcms_id' => $id, 'uid' => $this->_uid))->find();
        if (empty($repair_detail)) {
            $this->returnCode('20090210');
        }

        if ($repair_detail['wid']) {
            $this->worker($repair_detail['wid']);
        }
        if (empty(I('comment'))) {
            $this->returnCode('73000015');
        }
        $inputimg = implode(';', I('inputimg', []));
        $picArr = isset($inputimg) ? $inputimg : '';
        $data_repair['comment_pic'] = $picArr;
        $data_repair['comment'] = htmlspecialchars(I('comment'));
        $data_repair['comment_time'] = $_SERVER['REQUEST_TIME'];
        $data_repair['score'] = intval(I('score', ''));
        $data_repair['status'] = 4;


        if ($repair_id = D('House_village_repair_list')->where(array('pigcms_id' => $id, 'uid' => $this->_uid))->save($data_repair)) {

            D('House_worker')->add_score($repair_detail['wid'], $data_repair['score']);
            D('House_village_repair_log')->add_log(array('status' => 4, 'repair_id' => $id));
            $this->returnCodeOk(L_('提交成功'));
        } else {
            $this->returnCodeOk(L_('提交失败'));
        }
    }

    public function utilities_image()
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => '上传的文件超过了 php.ini 中 upload_max_filesize 选项限制的值',
            UPLOAD_ERR_FORM_SIZE => '上传文件的大小超过了 HTML 表单中 MAX_FILE_SIZE 选项指定的值',
            UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败'
        ];
        if ($_FILES['imgFile']['error'] === UPLOAD_ERR_OK) {
            $image = D('Image')->handle(0, 'house', 2, array('size' => 10), false);
            if ($image['error']) {
                $this->returnCode(1001, [], $image['message']);
            } else {
                $imageUrl = replace_file_domain($image['url']['imgFile']);
                $imageUrl_path = $image['url']['imgFile'];
                $this->returnCode(0, ['url' => thumb_img($imageUrl, 200, 200, 'fill'), 'imageUrl_path' => $imageUrl_path, 'imageUrl' => $imageUrl]);
            }
        } else {
            $this->returnCode(1001, [], isset($errors[$_FILES['imgFile']['error']]) ? $errors[$_FILES['imgFile']['error']] : '上传失败');
        }
    }


    public function add_utilities()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $bind_info=D('house_village_user_bind')->field(true)->where(array('pigcms_id' => $pigcms_id))->find();
        if (empty($bind_info)||$bind_info['status']!=1){
            $this->returnCodeError('无有效住户身份，可进入个人中心申请入住');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $content = I('content');
        if (empty($content)) {
            $this->returnCode('20070002');
        }
        if (empty(I('type'))) {
            $this->returnCode('20090211');
        }
        /*if(I('type') == 1){
            if(empty(I('repair_type'))){
                $this->returnCode('20090252');
            }
            if(I('repair_type') == '2'){
                if(empty(I('repair_time'))){
                    $this->returnCodeError('在线报修时间必须填!');
                }
            }
        }*/
		if (empty(I('cate_id'))&&I('type') != 2) {
            $this->returnCodeError('请选择类型');
        }
        $inputimg = implode('|', I('inputimg', []));
        $picArr = isset($inputimg) ? $inputimg : '';
        $data_repair['pic'] = $picArr;
        $data_repair['content'] = $content;
        $data_repair['village_id'] = $village_id;
        $data_repair['uid'] = $this->_uid;
        $data_repair['bind_id'] = $pigcms_id;
        $data_repair['is_read'] = '0';
        $data_repair['status'] = '0';
        $data_repair['type'] = I('type');
        $data_repair['cate_id'] = I('cate_id','');//分类id
        $data_repair['cate_fid'] = I('cate_fid','');//分类fid
        $data_repair['time'] = $_SERVER['REQUEST_TIME'];
        if(I('type') == 1){
            if(empty(I('classify_id'))){
                $this->returnCode('20090252');
            }
            $cate=D('House_village_repair_cate')->where(['id'=>$data_repair['cate_id']])->find();
            if(!$cate){
                $this->returnCodeOk(L_('该故障类型不存在'));
            }
            //cate_fid 故障类型一级分类id  cate_id 故障类型二级分类id
            if(intval($cate['parent_id']) == 0){
                $data_repair['cate_fid']=$data_repair['cate_id'];
                $data_repair['cate_id']=0;
            }else{
                $data_repair['cate_fid']=$cate['parent_id'];
            }
            $data_repair['classify_id'] = I('classify_id',0);
            $classify=D('House_village_repair_classify')->where(['id'=>$data_repair['classify_id'],'del_time'=>0,'village_id'=>$village_id])->find();
            if(empty($classify)){
                $this->returnCodeOk(L_('该报修类别不存在'));
            }
            $data_repair['repair_type']=$classify['type'];
            if($classify['type'] == 2){
                if(empty(I('repair_time'))){
                    $this->returnCodeError('在线报修时间必须填!');
                }
                $data_repair['repair_time'] = strtotime(I('repair_time'));
            }
        }
        if ($repair_id = D('House_village_repair_list')->data($data_repair)->add()) {
            D('House_village_repair_log')->add_log(array('status' => 0, 'repair_id' => $repair_id));
            $this->returnCodeOk(L_('提交成功'));
        } else {
            $this->returnCodeOk(L_('提交失败'));
        }
    }

    private function worker($wid)
    {
        $worker = D('House_worker')->field(true)->where(array('wid' => $wid))->find();
        $this->assign('worker', $worker);
    }


    public $pay_list_type = array(
        'property' => '物业费',
        'water' => '水费',
        'electric' => '电费',
        'gas' => '燃气费',
        'park' => '停车费',
        'custom' => '其他缴费',
        'custom_payment' => '自定义缴费',
    );


    public function village_property_pay()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);
        $arr = [];
        $now_user_info_data = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);

        //家属 获取业主的欠费信息
        if ($now_user_info_data['parent_id']) {
            $now_user_info_data = $this->get_user_village_info($now_user_info_data['parent_id'], $village_id, $this->_uid);
        }
        if ($now_user_info_data['floor_id']) {
            $database_house_village_floor = D('House_village_floor');
            $floor_where['status'] = 1;
            $floor_where['floor_id'] = $now_user_info_data['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_where)->find();
            $database_house_village_floor_type = D('House_village_floor_type');
            $type_where['status'] = 1;
            $type_where['id'] = $floor_info['floor_type'];
            if ($floor_type_name = $database_house_village_floor_type->where($type_where)->getField('name')) {
                $now_user_info_data['floor_type_name'] = $floor_type_name;
            } else {
                $now_user_info_data['floor_type_name'] = '暂无';
            }
        }
        //基本信息
        $now_user_info['housesize'] = $now_user_info_data['housesize'];
        $now_user_info['floor_type_name'] = empty($now_user_info_data['floor_type_name']) ? '暂无' : $now_user_info_data['floor_type_name'];
        $now_user_info['property_time_str'] = ($now_user_info_data['property_starttime'] ? date('Y-m-d', $now_user_info_data['property_starttime']) : '暂无') . ' 至 ' . ($now_user_info_data['property_endtime'] ? date('Y-m-d', $now_user_info_data['property_endtime']) : '暂无');


        //物业缴费周期
        $database_house_village_property = D('House_village_property');
        $property_condition['village_id'] = $now_village['village_id'];
        $property_condition['status'] = 1;
        $property_list = $database_house_village_property->house_village_proerty_page_list($property_condition, true, 'property_month_num desc', 99999);

        $property_list = $property_list['list'];

        if (!$property_list['list']) {
            $this->returnCode('20120012');
        }

        $property_data_list = [];
        foreach ($property_list['list'] as $k => $v) {
            if ($v['property_month_num']) {
                $list['property_month_num_desc'] = $v['property_month_num'] . "个月";
            }
            if ($v['presented_property_month_num'] > 0) {
                $list['presented_property_month_num_desc'] = "送" . $v['presented_property_month_num'] . "个月";
            } else {
                $list['presented_property_month_num_desc'] = "";
            }
            $list['property_month_num'] = $v['property_month_num'];
            $list['presented_property_month_num'] = $v['presented_property_month_num'];
            if ($v['diy_type'] == 1) {
                $list['diy_content'] = $v['diy_content'];
            }
            $list['id'] = $v['id'];
            $list['village_id'] = $v['village_id'];
            $property_data_list[] = $list;
        }
        $arr['property_list'] = $property_data_list;
        $standard_id = M('House_village_property_standard_bind')->where(['pigcms_id'=>$now_user_info_data['vacancy_id'],'is_del'=>1])->field('standard_id')->find();
        if(!$standard_id['standard_id']){
            $arr['total_price'] = 0;
            $now_user_info['property_fee'] = 0;
        }else{
            $date = M('House_village_property_standard')->where(['id'=>$standard_id['standard_id']])->field('date_month')->find();
            $arr['total_price'] = $this->get_all_fee(unserialize($date['date_month']),$now_user_info_data['housesize'],strtotime(date('Y-m',time())),$property_list['list'][0]['property_month_num']);
            $arr['total_price'] = getFormatNumber($arr['total_price']);

            $now_property_fee = $this->get_now_property_fee(unserialize($date['date_month']),time());
            $now_user_info['property_fee'] = getFormatNumber($now_property_fee);
        }
        $arr['now_user_info'] = $now_user_info;
        $arr['has_property_pay'] = $now_village['has_property_pay'];
        $arr['min_num'] = 1;
        $arr['max_num'] = 36;
        $this->returnCode(0, $arr);
    }


    public function add_presented_property_month()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $id = I('id');//物业缴费周期不存在
        if (!$id) {
            $this->returnCode('20090180');
        }
        //郭先森
        $database_house_village_property = D('House_village_property');
        $where['id'] = $id;
        $property_info = $database_house_village_property->where($where)->find();
        if ($property_info['diy_type']==0) {
            $property_info['diy_content'] = '';
        }
        //==>郭先森==>去掉不需要的
        unset($property_info['add_time']);
        unset($property_info['diy_type']);
        unset($property_info['status']);
        if (!empty($property_info)) {
            $database_house_village_user_bind = D('House_village_user_bind');
            $database_house_village_floor = D('House_village_floor');
            $bind_info = $database_house_village_user_bind->get_one_by_bindId($pigcms_id);//===>郭先森存入房间id
            $floor_where['floor_id'] = $bind_info['floor_id'];
            $floor_where['status'] = 1;
            $floor_info = $database_house_village_floor->house_village_floor_detail($floor_where);
            $floor_info = $floor_info['detail'];



            if ($bind_info['parent_id']) {
                $parent_info = $database_house_village_user_bind->get_one_by_bindId($bind_info['parent_id']);
                $bind_info['housesize'] = $parent_info['housesize'];
            }

            $standard_id = M('House_village_property_standard_bind')->where(['pigcms_id'=>$bind_info['vacancy_id'],'is_del'=>1])->field('standard_id')->find();
            if(!$standard_id['standard_id']){
                $total_price = 0;
            }else{
                $date = M('House_village_property_standard')->where(['id'=>$standard_id['standard_id']])->field('date_month')->find();
                $total_price = $this->get_all_fee(unserialize($date['date_month']),$bind_info['housesize'],strtotime(date('Y-m',time())),$property_info['property_month_num']);
            }

            //$total_price = floatval($property_fee) * floatval($bind_info['housesize']) * floatval($property_info['property_month_num']);

            //计算物业费和抵扣金额
            //判断是否允许使用积分
            $village_config = D('House_village_config')->where(array('village_id' => $floor_info['village_id']))->find();

            //首先得到 积分比例 和 用户总积分
            $system_config = D('Config')->get_config();

            //得到多少积分抵扣一元
            $moneytointegral = $system_config['user_score_use_percent'];
            //得到用户总积分
            $userinfo = D('User')->get_user($this->_uid); //===>郭先森===>传入uid
            $user_score_count = $userinfo['score_count'];

            //第一步 判断是否允许使用积分 (注意 这里是针对设置了小区本身的缴费配置)
            if ($village_config['village_pay_use_integral'] == 1) { //允许使用积分 针对小区开启

                if ($village_config['village_pay_owe_use_integral'] == 1) { //欠缴物业费允许使用积分

                    $property_info_arr = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                } else { // 欠缴物业费不允许使用积分情况

                    //首先计算缴费月份 并且得到是否欠缴物业费

                    $database_house_village_property_paylist = D('House_village_property_paylist');
                    $pay_list = $database_house_village_property_paylist->where(array('bind_id' => $this->village_bind['pigcms_id'], 'uid' => $this->_uid))->order('add_time asc')->select();

                    if (!empty($pay_list)) {
                        $start_pay_info = reset($pay_list);
                        $end_pay_info = end($pay_list);
                        if ($start_pay_info && $end_pay_info) {

                            //这里判断是否欠缴物业费
                            if ($end_pay_info['end_time'] > time()) {

                                $property_info_arr = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                            } else {

                                $date1 = explode("-", date("Y-m-d"));
                                $date2 = explode("-", date("Y-m-d", $end_pay_info['end_time']));
                                $time1 = strtotime(date("Y-m-d"));
                                $time2 = strtotime(date("Y-m-d", $end_pay_info['end_time']));
                                $months = abs($date1[0] - $date2[0]) * 12;
                                if ($time1 > $time2) {
                                    $owe_mouth = $months + $date1[1] - $date2[1];
                                } else {
                                    $owe_mouth = $months + $date2[1] - $date1[1];
                                }

                                if ($owe_mouth >= floatval($property_info['property_month_num'])) {
                                    $property_info_arr['use_total_score_count'] = 0;
                                    $property_info_arr['use_total_money'] = 0;
                                } else {
                                    $owe_money = $this->get_all_fee(unserialize($date['date_month']),$bind_info['housesize'],strtotime(date('Y-m',time())),$owe_mouth);
                                    $now_total_integral_money = $total_price - $owe_money;

                                    $property_info_arr = $this->ajax_integral_info($now_total_integral_money, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                                }

                            }

                        } else {
                            $property_info_arr = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);
                        }
                    } else { // 第一次缴物业费 就不存在欠费
                        $property_info_arr = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                    }


                }

            } elseif ($village_config['village_pay_use_integral'] == 0) { // 继承系统设置

                if ($system_config['village_pay_use_integral'] == 1) {

                    if ($system_config['village_owe_pay_use_integral'] == 1) { //欠缴物业费允许使用积分

                        $property_info_arr = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                    } else { // 欠缴物业费不允许使用积分情况

                        //首先计算缴费月份 并且得到是否欠缴物业费
                        $database_house_village_property_paylist = D('House_village_property_paylist');

                        //通过房间号处理
                        $pay_list = $database_house_village_property_paylist->where(array('bind_id' => $pigcms_id, 'uid' => $this->_uid))->order('add_time asc')->select();

                        if (!empty($pay_list)) {
                            $start_pay_info = reset($pay_list);
                            $end_pay_info = end($pay_list);
                            if ($start_pay_info && $end_pay_info) {

                                //这里判断是否欠缴物业费
                                if ($end_pay_info['end_time'] > time()) {

                                    $property_info_arr = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                                } else {

                                    $date1 = explode("-", date("Y-m-d"));
                                    $date2 = explode("-", date("Y-m-d", $end_pay_info['end_time']));
                                    $time1 = strtotime(date("Y-m-d"));
                                    $time2 = strtotime(date("Y-m-d", $end_pay_info['end_time']));
                                    $months = abs($date1[0] - $date2[0]) * 12;
                                    if ($time1 > $time2) {
                                        $owe_mouth = $months + $date1[1] - $date2[1];
                                    } else {
                                        $owe_mouth = $months + $date2[1] - $date1[1];
                                    }

                                    if ($owe_mouth >= floatval($property_info['property_month_num'])) {
                                        $property_info_arr['use_total_score_count'] = 0;
                                        $property_info_arr['use_total_money'] = 0;
                                    } else {
                                        $owe_money = $this->get_all_fee(unserialize($date['date_month']),$bind_info['housesize'],strtotime(date('Y-m',time())),$owe_mouth);
                                        $now_total_integral_money = $total_price - $owe_money;
                                        $property_info_arr = $this->ajax_integral_info($now_total_integral_money, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                                    }

                                }

                            } else {
                                $property_info_arr = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);
                            }
                        } else { // 第一次缴物业费 就不存在欠费
                            $property_info_arr = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                        }


                    }

                } else {

                    $property_info_arr['use_total_score_count'] = 0;
                    $property_info_arr['use_total_money'] = 0;

                }

            } else {
                $property_info_arr['use_total_score_count'] = 0;
                $property_info_arr['use_total_money'] = 0;

            }

            $property_info['total_price'] = getFormatNumber($total_price);
            $property_info['use_total_score_count'] = $property_info_arr['use_total_score_count'];
            $property_info['use_total_money'] = $property_info_arr['use_total_money'];
            if ($property_info['property_month_num'] > 0) {
                $property_info['property_month_num_desc'] = '送' . $property_info['property_month_num'] . '个月';
            } else {
                $property_info['property_month_num_desc'] = '';
            }
            if ($property_info['presented_property_month_num']) {
                $property_info['presented_property_month_num_desc'] = '送' . $property_info['presented_property_month_num'] . '个月';
            } else {
                $property_info['presented_property_month_num_desc'] = '';
            }
            $this->returnCode(0, $property_info);
        } else {
            $this->returnCode(0, $property_info);
        }

    }


    public function add_diy_presented_property_month()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $diy_propertyt_month_num = I('diy_propertyt_month_num');
        if ($diy_propertyt_month_num <= 0 || $diy_propertyt_month_num > 36) {
            $this->returnCode('20090207');
        }

        $database_house_village_property = D('House_village_property');

        $where['village_id'] = $village_id;
        $where['status'] = 1;
        $property_list = $database_house_village_property->house_village_proerty_page_list($where, true, 'property_month_num desc', 99999);

        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_floor = D('House_village_floor');
        $bind_info = $database_house_village_user_bind->get_one_by_bindId($pigcms_id);//===>郭先森

        $floor_where['floor_id'] = $bind_info['floor_id'];
        $floor_where['status'] = 1;
        $floor_info = $database_house_village_floor->house_village_floor_detail($floor_where);
        $floor_info = $floor_info['detail'];

        $standard_id = M('House_village_property_standard_bind')->where(['pigcms_id'=>$bind_info['vacancy_id'],'is_del'=>1])->field('standard_id')->find();
        if(!$standard_id['standard_id']){
            $property_fee = 0;
            $total_price = 0;
        }else{
            $date = M('House_village_property_standard')->where(['id'=>$standard_id['standard_id']])->field('date_month')->find();
            $property_fee = $this->get_now_property_fee(unserialize($date['date_month']),time());
            $total_price = floatval($property_fee) * floatval($bind_info['housesize']) * floatval($diy_propertyt_month_num);
        }
        if ($bind_info['parent_id']) {
            $parent_info = $database_house_village_user_bind->get_one_by_bindId($bind_info['parent_id']);
            $bind_info['housesize'] = $parent_info['housesize'];
        }

        //计算物业费和抵扣金额
        //判断是否允许使用积分
        $village_config = D('House_village_config')->where(array('village_id' => $floor_info['village_id']))->find();

        //首先得到 积分比例 和 用户总积分
        $system_config = D('Config')->get_config();

        //得到多少积分抵扣一元
        $moneytointegral = $system_config['user_score_use_percent'];
        //得到用户总积分
        $userinfo = D('User')->get_user($this->_uid);//===>郭先森===>uid
        $user_score_count = $userinfo['score_count'];

        //第一步 判断是否允许使用积分 (注意 这里是针对设置了小区本身的缴费配置)
        if ($village_config['village_pay_use_integral'] == 1) { //允许使用积分 针对小区开启

            if ($village_config['village_pay_owe_use_integral'] == 1) { //欠缴物业费允许使用积分

                $property_info = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

            } else { // 欠缴物业费不允许使用积分情况

                //首先计算缴费月份 并且得到是否欠缴物业费

                $database_house_village_property_paylist = D('House_village_property_paylist');
                $pay_list = $database_house_village_property_paylist->where(array('bind_id' => $pigcms_id, 'uid' => $this->_uid))->order('add_time asc')->select();

                if (!empty($pay_list)) {
                    $start_pay_info = reset($pay_list);
                    $end_pay_info = end($pay_list);
                    if ($start_pay_info && $end_pay_info) {

                        //这里判断是否欠缴物业费
                        if ($end_pay_info['end_time'] > time()) {

                            $property_info = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                        } else {

                            $date1 = explode("-", date("Y-m-d"));
                            $date2 = explode("-", date("Y-m-d", $end_pay_info['end_time']));
                            $time1 = strtotime(date("Y-m-d"));
                            $time2 = strtotime(date("Y-m-d", $end_pay_info['end_time']));
                            $months = abs($date1[0] - $date2[0]) * 12;
                            if ($time1 > $time2) {
                                $owe_mouth = $months + $date1[1] - $date2[1];
                            } else {
                                $owe_mouth = $months + $date2[1] - $date1[1];
                            }

                            if ($owe_mouth >= floatval($property_info['property_month_num'])) {
                                $property_info['use_total_score_count'] = 0;
                                $property_info['use_total_money'] = 0;
                            } else {

                                $now_total_integral_money = $total_price - floatval($property_fee) * floatval($bind_info['housesize']) * $owe_mouth;

                                $property_info = $this->ajax_integral_info($now_total_integral_money, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                            }

                        }

                    } else {
                        $property_info = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);
                    }
                } else { // 第一次缴物业费 就不存在欠费
                    $property_info = $this->ajax_integral_info($total_price, $village_config['use_max_integral_percentage'], $village_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                }


            }

        } elseif ($village_config['village_pay_use_integral'] == 0) { // 继承系统设置

            if ($system_config['village_pay_use_integral'] == 1) {

                if ($system_config['village_owe_pay_use_integral'] == 1) { //欠缴物业费允许使用积分

                    $property_info = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                } else { // 欠缴物业费不允许使用积分情况

                    //首先计算缴费月份 并且得到是否欠缴物业费

                    $database_house_village_property_paylist = D('House_village_property_paylist');
                    $pay_list = $database_house_village_property_paylist->where(array('bind_id' => $pigcms_id, 'uid' => $this->_uid))->order('add_time asc')->select();

                    if (!empty($pay_list)) {
                        $start_pay_info = reset($pay_list);
                        $end_pay_info = end($pay_list);
                        if ($start_pay_info && $end_pay_info) {

                            //这里判断是否欠缴物业费
                            if ($end_pay_info['end_time'] > time()) {

                                $property_info = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                            } else {

                                $date1 = explode("-", date("Y-m-d"));
                                $date2 = explode("-", date("Y-m-d", $end_pay_info['end_time']));
                                $time1 = strtotime(date("Y-m-d"));
                                $time2 = strtotime(date("Y-m-d", $end_pay_info['end_time']));
                                $months = abs($date1[0] - $date2[0]) * 12;
                                if ($time1 > $time2) {
                                    $owe_mouth = $months + $date1[1] - $date2[1];
                                } else {
                                    $owe_mouth = $months + $date2[1] - $date1[1];
                                }

                                if ($owe_mouth >= floatval($property_info['property_month_num'])) {
                                    $property_info['use_total_score_count'] = 0;
                                    $property_info['use_total_money'] = 0;
                                } else {

                                    $now_total_integral_money = $total_price - floatval($property_fee) * floatval($bind_info['housesize']) * $owe_mouth;

                                    $property_info = $this->ajax_integral_info($now_total_integral_money, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                                }

                            }

                        } else {
                            $property_info = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);
                        }
                    } else { // 第一次缴物业费 就不存在欠费
                        $property_info = $this->ajax_integral_info($total_price, $system_config['use_max_integral_percentage'], $system_config['use_max_integral_num'], $moneytointegral, $user_score_count);

                    }
                }

            } else {

                $property_info['use_total_score_count'] = 0;
                $property_info['use_total_money'] = 0;

            }

        } else {
            $property_info['use_total_score_count'] = 0;
            $property_info['use_total_money'] = 0;

        }


        if ($property_list['list']['list']) {
            foreach ($property_list['list']['list'] as $property) {

                if ($diy_propertyt_month_num / $property['property_month_num'] > 1) {
                    if ($property['diy_type'] == 0) {

                        $arr['max_presented_property_month'] = $property['presented_property_month_num'] * intval($diy_propertyt_month_num / $property['property_month_num']);
                        $arr['total_price'] = getFormatNumber($total_price);
                        $arr['diy_type'] = 0;
                        $arr['property_id'] = $property['id'];
                        $arr['use_total_score_count'] = $property_info['use_total_score_count'];
                        $arr['use_total_money'] = $property_info['use_total_money'];
                        if ($arr['max_presented_property_month']) {
                            $arr['presented_property_month_num'] = $arr['max_presented_property_month'];
                            $arr['presented_property_month_num_desc'] = '送' . $arr['max_presented_property_month'] . '个月';
                            unset($arr['max_presented_property_month']);
                        } else {
                            unset($arr['max_presented_property_month']);
                            $arr['presented_property_month_num'] = 0;
                            $arr['presented_property_month_num_desc'] = '';
                        }
                        $this->returnCode(0, $arr);

                    } else {

                        $arr['diy_content'] = $property['diy_content'];
                        $arr['total_price'] = getFormatNumber($total_price);
                        $arr['diy_type'] = 1;
                        $arr['property_id'] = $property['id'];
                        $arr['use_total_score_count'] = $property_info['use_total_score_count'];
                        $arr['use_total_money'] = $property_info['use_total_money'];

                        $this->returnCode(0, $arr);
                    }
                } elseif ($diy_propertyt_month_num >= $property['property_month_num']) {
                    if ($property['diy_type'] == 0) {

                        $arr['max_presented_property_month'] = $property['presented_property_month_num'];
                        $arr['total_price'] = getFormatNumber($total_price);
                        $arr['diy_type'] = 0;
                        $arr['property_id'] = $property['id'];
                        $arr['use_total_score_count'] = $property_info['use_total_score_count'];
                        $arr['use_total_money'] = $property_info['use_total_money'];
                        if ($arr['max_presented_property_month']) {
                            $arr['presented_property_month_num'] = $arr['max_presented_property_month'];
                            $arr['presented_property_month_num_desc'] = '送' . $arr['max_presented_property_month'] . '个月';
                            unset($arr['max_presented_property_month']);
                        } else {
                            unset($arr['max_presented_property_month']);
                            $arr['presented_property_month_num'] = 0;
                            $arr['presented_property_month_num_desc'] = '';
                        }

                        $this->returnCode(0, $arr);

                    } else {

                        $arr['diy_content'] = $property['diy_content'];
                        $arr['total_price'] = getFormatNumber($total_price);
                        $arr['diy_type'] = 1;
                        $arr['property_id'] = $property['id'];
                        $arr['use_total_score_count'] = $property_info['use_total_score_count'];
                        $arr['use_total_money'] = $property_info['use_total_money'];
                        $this->returnCode(0, $arr);
                    }
                }
            }

            $arr['max_presented_property_month'] = 0;
            $arr['total_price'] = getFormatNumber($total_price);
            $arr['diy_type'] = 0;
            $arr['use_total_score_count'] = $property_info['use_total_score_count'];
            $arr['use_total_money'] = $property_info['use_total_money'];
            if ($arr['max_presented_property_month'] == 0) {
                unset($arr['max_presented_property_month']);
                $arr['presented_property_month_num'] = 0;
                $arr['presented_property_month_num_desc'] = '';
            }
            $this->returnCode(0, $arr);
        } else {
            $arr['max_presented_property_month'] = 0;
            $arr['total_price'] = getFormatNumber($total_price);
            $arr['diy_type'] = 0;
            $arr['use_total_score_count'] = $property_info['use_total_score_count'];
            $arr['use_total_money'] = $property_info['use_total_money'];
            if ($arr['max_presented_property_month'] == 0) {
                unset($arr['max_presented_property_month']);
                $arr['presented_property_month_num'] = 0;
                $arr['presented_property_month_num_desc'] = '';
            }
            $this->returnCode(0, $arr);
        }


    }


    public function property_go_pay()
    {
        $base_url = D('House_village')->base_url;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息

        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }
        if (empty(I('money'))) {
            $this->returnCode('20120048');
        }

        $pay_type = I('pay_type', 'property');
        $pay_name = $this->pay_list_type[$pay_type];//缴费类型
        if (empty($pay_name)) {
            $this->returnCode('20120011');
        }

        if (empty($now_village['property_price'])) {
            $this->returnCode('20120012');//不支持缴纳物业费===>郭先森
        }
        if (I('property_month_num') > 36 || I('property_month_num') <= 0) {
            $this->returnCode('20090207');
        }

        $order_list = D('House_village_user_paylist')->field('`ydate`,`mdate`,`property_price` AS `price`')->where(array('usernum' => $now_user_info['usernum']))->order('`pigcms_id` DESC')->select();
        foreach ($order_list as $key => $value) {
            $order_list[$key]['desc'] = '物业费 ' . floatval($value['price']) . C('config.Currency_txt') . '';
        }
        if ($now_user_info['floor_id']) {
            $database_house_village_floor = D('House_village_floor');

            $floor_where['status'] = 1;
            $floor_where['floor_id'] = $now_user_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_where)->find();
            if ($floor_info['property_fee'] != '0.00') {
                $now_user_info['property_fee'] = $floor_info['property_fee'];
            } else {
                $village_info = D('House_village')->where(array('village_id' => $now_village['village_id']))->find();
                $now_user_info['property_fee'] = $village_info['property_price'];
            }
            $database_house_village_floor_type = D('House_village_floor_type');

            $type_where['status'] = 1;
            $type_where['id'] = $floor_info['floor_type'];
            if ($floor_type_name = $database_house_village_floor_type->where($type_where)->getField('name')) {
                $now_user_info['floor_type_name'] = $floor_type_name;
            } else {
                $now_user_info['floor_type_name'] = '暂无';
            }
        } else {
            $village_info = D('House_village')->where(array('village_id' => $now_village['village_id']))->find();
            $now_user_info['property_fee'] = $village_info['property_price'];
        }
        $data_order['order_name'] = $pay_name;
        $data_order['property_month_num'] = intval(I('property_month_num') + 0);
        $data_order['money'] = I('money') + 0;
        $data_order['house_size'] = $now_user_info['housesize'] ? $now_user_info['housesize'] : '0.00';
        $data_order['property_fee'] = $now_user_info['property_fee'] ? $now_user_info['property_fee'] : '0.00';
        $data_order['floor_type_name'] = $now_user_info['floor_type_name'] ? $now_user_info['floor_type_name'] : '';


        $data_order['uid'] = $this->_uid;
        $data_order['bind_id'] = $now_user_info['pigcms_id'];
        $data_order['village_id'] = $now_village['village_id'];
        $data_order['time'] = $_SERVER['REQUEST_TIME'];
        $data_order['paid'] = 0;
        $data_order['order_type'] = $pay_type;
        if($now_user_info['property_endtime'] < time()) {
            $data_order['is_owe'] = 1;
        }


        if (I('house_village_property_id')) {
            $database_house_village_property = D('House_village_property');

            $property_where['status'] = 1;
            $property_where['id'] = I('house_village_property_id');
            $house_village_property_info = $database_house_village_property->house_village_property_detail($property_where);
            if (!$house_village_property_info['status']) {
                $this->returnCode('20120012');
            } else {
                $house_village_property_info = $house_village_property_info['detail'];
                $data_order['diy_type'] = $house_village_property_info['diy_type'];
                if ($house_village_property_info['diy_type'] == 1) {
                    $data_order['diy_content'] = $house_village_property_info['diy_content'];
                } else {
                    $data_order['presented_property_month_num'] = intval(I('presented_property_month_num') + 0);
                }
            }
        } else {
            $data_order['presented_property_month_num'] = intval(I('presented_property_month_num') + 0);
        }


        $userinfo = D('User')->get_user($this->_uid);

        $property_info = D('House_village_pay_order')->get_score($data_order, $userinfo);
        $data_order['score_can_use'] = $property_info['use_total_score_count'];
        $data_order['score_can_pay'] = $property_info['use_total_money'];
        $data_order['score_percent'] = $property_info['score_percent'];
        $data_order['score_can_get'] = $property_info['generate_integral'];

        $score_data['score'] = $property_info['use_total_score_count'];
        $score_data['desc'] = "缴纳" . $data_order['order_name'] . " " . I('money') . C('config.Currency_txt') . " 支出积分";
        $score_data['generate_integral'] = $property_info['generate_integral'];
        $score_data['generate_integral_desc'] = "缴纳" . $data_order['order_name'] . " " . I('money') . C('config.Currency_txt') . " 增加积分";

        if ($order_id = D('House_village_pay_order')->data($data_order)->add()) {
            $arr = [];
            //$arr['order_url'] = $this->config['site_url'] .'/wap.php?g=Wap&c=House&a=pay_order&order_id='.$order_id.'&village_id='.$village_id.'&score='.$score_data['score'].'&desc='.$score_data['desc'] .'&generate_integral='.$score_data['generate_integral'].'&generate_integral_desc='.$score_data['generate_integral_desc'];
//            $arr['order_id'] = $order_id;
//            $arr['village_id'] = $village_id;
//            $arr['score'] = $score_data['score'];
//            $arr['desc'] = $score_data['desc'];
//            $arr['generate_integral'] = $score_data['generate_integral'];
//            $arr['generate_integral_desc'] = $score_data['generate_integral_desc'];

            //添加到订单，直接支付
            $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $pay_order_param = array(
                'business_type' => 'house_village_pay',
                'business_id' => $now_order['order_id'],
                'order_name' => $now_order['order_name'],
                'uid' => $now_order['uid'],
                'total_money' => $now_order['money'],
                'wx_cheap' => 0,
            );
            if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                $pay_order_param['is_own'] = 5;
            } else {
                $pay_order_param['is_own'] = 4;

            }

            $plat_order_result = D('Plat_order')->add_order($pay_order_param);
            if ($plat_order_result['error_code']) {
                $this->returnCodeError($plat_order_result['error_msg']);
            }
            $arr['type'] = 'plat';
            $arr['order_id'] = $plat_order_result['order_id'];
            $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
            $this->returnCode(0, $arr);

        } else {
            $this->returnCode('40000002');
        }


    }


    #计算是否使用积分 -
    public function ajax_integral_info($total_price, $use_max_integral_percentage, $use_max_integral_num, $moneytointegral, $user_score_count)
    {

        /****************************************************************
         * $total_price 总价格
         * $use_max_integral_percentage 使用最大积分占总额百分比
         * $use_max_integral_num 允许使用的最大积分
         * $moneytointegral 多少积分抵扣一元
         * $user_score_count 用户总共多少积分
         ****************************************************************/
        if ($user_score_count <= 0) {
            $property_info['use_total_score_count'] = 0;
            $property_info['use_total_money'] = 0;
            return $property_info;
        }
        if ($use_max_integral_percentage > 0) { //使用最大百分比

            //得到最大抵扣金额
            $max_use_price = sprintf("%.2f", $total_price * $use_max_integral_percentage / 100);

            //计算可以使用多少积分
            $use_total_score_count = floor($max_use_price * $moneytointegral);

            //这里计算用户应该支出的积分  和 应该抵扣的钱  和 要支付的钱
            if ($user_score_count < $use_total_score_count) {

                $property_info['use_total_money'] = sprintf("%.2f", $user_score_count / $moneytointegral);
                $property_info['use_total_score_count'] = $property_info['use_total_money'] * $moneytointegral;

            } else {
                $property_info['use_total_money'] = $max_use_price;
                $property_info['use_total_score_count'] = $use_total_score_count;

            }


        } elseif ($use_max_integral_num > 0) { //使用最大积分

            if ($use_max_integral_num < $user_score_count) {
                $property_info['use_total_money'] = sprintf("%.2f", $use_max_integral_num / $moneytointegral);
                $property_info['use_total_score_count'] = $property_info['use_total_money'] * $moneytointegral;
            } else {
                $property_info['use_total_money'] = sprintf("%.2f", $user_score_count / $moneytointegral);
                $property_info['use_total_score_count'] = $property_info['use_total_money'] * $moneytointegral;
            }

            if ($property_info['use_total_money'] > $total_price) { // 可抵扣金额大于支付金额
                $property_info['use_total_money'] = $total_price;
                $property_info['use_total_score_count'] = $total_price * $moneytointegral;
            }

        } else { // 否则不计算
            $property_info['use_total_score_count'] = 0;
            $property_info['use_total_money'] = 0;

        }
        return $property_info;

    }


    public function village_my_pay()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息
        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }
        // 楼层信息
        $now_floor = D('House_village_floor')->get_floor_info($now_user_info['floor_id']);

        //缴费
        $pay_list = array();
        $now_village['property_price'] = getFormatNumber($now_village['property_price']);
        $now_village['water_price'] = getFormatNumber($now_village['water_price']);
        $now_village['electric_price'] = getFormatNumber($now_village['electric_price']);
        $now_village['gas_price'] = getFormatNumber($now_village['gas_price']);
        $now_village['park_price'] = getFormatNumber($now_village['park_price']);

        // 计算欠缴物业费
        $standard_id = M('House_village_property_standard_bind')->where(['pigcms_id'=>$now_user_info['vacancy_id'],'is_del'=>1])->field('standard_id')->find();
        if(!$standard_id['standard_id']){
            $property_price = 0;
        }elseif ($now_user_info['property_endtime'] && $now_user_info['property_endtime'] < time()){
            /*$num = D('House_village_user_bind')->getTimeNum($now_user_info['property_endtime'], strtotime(date("Y-m-d")), 'M');
            if (floatval($now_floor['property_fee'])>0) {
                $property_price = floatval($now_floor['property_fee']) * floatval($now_user_info['housesize']) * floatval($num);
            } else {
                $property_price = floatval($now_village['property_price']) * floatval($now_user_info['housesize']) * floatval($num);
            }*/
            $date = M('House_village_property_standard')->where(['id'=>$standard_id['standard_id']])->field('date_month')->find();
            $num = D('House_village_user_bind')->getMonthNum($now_user_info['property_endtime'] + 1, time());
            if(date('d',time()) > date('d',$now_user_info['property_endtime'] + 1))
                $num+=1;
            $start_time = strtotime(date('Y-m',$now_user_info['property_endtime']));
            $dateMonth[] = $start_time;
            for ($i=1;$i<$num;$i++){
                $dateMonth[] = strtotime("+ $i month",$start_time);
            }
            $property_price = $this->property_price($dateMonth,unserialize($date['date_month']),$now_user_info['housesize']);
        }else{
            $property_price = 0;
        }
        if ($standard_id['standard_id'] || $property_price>0) {
            $pay_list[] = array(
                'type' => 'property',
                'name' => $this->pay_list_type['property'],
                'money' => floatval($property_price)?getFormatNumber($property_price):0,
                'bind_id' => 0,
                'paid_cycle' => 0,
                'property_month_num'=> count($dateMonth)?count($dateMonth):0,
            );
        }

        if ($now_village['water_price'] || $now_user_info['water_price']) {
            $pay_list[] = array(
                'type' => 'water',
                'name' => $this->pay_list_type['water'],
                'money' => floatval($now_user_info['water_price'])?getFormatNumber($now_user_info['water_price']):0,
                'bind_id' => 0,
                'paid_cycle' => 0,
            );
        }
        if ($now_village['electric_price'] || $now_user_info['electric_price']) {
            $pay_list[] = array(
                'type' => 'electric',
                'name' => $this->pay_list_type['electric'],
                'money' => floatval($now_user_info['electric_price'])?getFormatNumber($now_user_info['electric_price']):0,
                'bind_id' => 0,
                'paid_cycle' => 0,
            );
        }
        if ($now_village['gas_price'] || $now_user_info['gas_price']) {
            $pay_list[] = array(
                'type' => 'gas',
                'name' => $this->pay_list_type['gas'],
                'money' => floatval($now_user_info['gas_price'])?getFormatNumber($now_user_info['gas_price']):0,
                'bind_id' => 0,
                'paid_cycle' => 0,
            );
        }
        $house_village_park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
        if($house_village_park_config['park_versions'] == 2){
            //新版
            $pay_list[] = array(
                'type' => 'new_park',
                'name' => '停车费',
                'money' => 0,
                'bind_id' => 0,
                'paid_cycle' => 0,
            );
        }else{
            //老版
            if ($now_village['park_price'] || $now_user_info['park_price']) {
                $pay_list[] = array(
                    'type' => 'park',
                    'name' => $this->pay_list_type['park'],
                    'money' => floatval($now_user_info['park_price'])?getFormatNumber($now_user_info['park_price']):0,
                    'bind_id' => 0,
                    'paid_cycle' => 0,
                );
            }
        }



        $payment_list = D('')->table(array(C('DB_PREFIX') . 'house_village_payment_standard_bind' => 'psb',
            C('DB_PREFIX') . 'house_village_payment_standard' => 'ps',
            C('DB_PREFIX') . 'house_village_payment' => 'p'))
            ->where("psb.pigcms_id= '" . $now_user_info['pigcms_id'] . "' AND p.payment_id = psb.payment_id AND ps.standard_id = psb.standard_id AND psb.village_id=$village_id")->select();
        $payment_list = $payment_list ? $payment_list : array();

        // 车位缴费
        $position_payment_list = D('House_village_bind_position')->get_user_position_payment_list(array('pigcms_id' => $now_user_info['pigcms_id']));
        if ($position_payment_list) {
            $payment_list = array_merge($payment_list, $position_payment_list);
        }
        $cycle_type = array('Y' => 'year', 'M' => 'month', 'D' => 'day');
        foreach ($payment_list as $kk => $value) {
            if ($value['garage_num']) {
                $payment_list[$kk]['payment_name'] = $value['payment_name'] . '(' . $value['garage_num'] . '-' . $value['position_num'] . ')';
            }

            $payment_list[$kk]['pay_icon'] = file_domain() . $value['pay_icon'];

            if ($value['cycle_sum'] - $value['paid_cycle'] <= 0) {
                // 签订周期已缴完
                unset($payment_list[$kk]);
                continue;
            }

            switch ($value['cycle_type']) {
                case 'Y':
                    $end_time = $value['start_time'] + $value['pay_cycle']*$value['paid_cycle']*86400*365;
                    break;
                case 'M':
                    $end_time = $value['start_time'] + $value['pay_cycle']*$value['paid_cycle']*86400*30;
                    break;
                case 'D':
                    $end_time = $value['start_time'] + $value['pay_cycle']*$value['paid_cycle']*86400;
                    break;
            }
            if ($end_time < time()) {
                $num = D('House_village_user_bind')->getTimeNum($end_time, time(), $value['cycle_type']);
                $num = ceil($num / $value['pay_cycle']);
                $num = min($num, $value['cycle_sum']);
                $payment_list[$kk]['num'] = $num;
                if ($value['pay_type'] == 1) {
                    $payment_list[$kk]['money'] = round($value['pay_money'] * $num, 2);
                } else {
                    $payment_list[$kk]['money'] = round($value['pay_money'] * $num * $value['metering_mode_val'], 2);
                }
            } else {
                $payment_list[$kk]['num'] = 0;
                $payment_list[$kk]['money'] = 0;

            }
        }
        // $arr['payment_list'] = $payment_list;

        $dataList = [];
        foreach ($payment_list as $k => $v) {
            $dataList[] = array(
                'type' => 'custom_payment',
                'name' => $v['payment_name'],
                'money' => $v['money'],
                'bind_id' => $v['bind_id'],
                'paid_cycle' => $v['num'],
            );
        }
        $payment_list = array_merge($pay_list, $dataList);

        $arr['pay_list'] = $payment_list;

        if($now_village['has_custom_pay'] == 1){
            $arr['has_custom_pay'] = true;
        }else{
            $arr['has_custom_pay'] = false;
        }
        $this->returnCode(0, $arr);
    }

    public function all_go_pay()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);


        $login_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息
        //家属 获取业主的欠费信息
        if ($login_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($login_user_info['parent_id'], $village_id, $this->_uid);
        } else {
            $now_user_info = $login_user_info;
        }

        if (empty(I('money'))) {
            $this->returnCode('20120048');
        }
        if (count($_POST['all_post']) > 1) {
            // uid 和 bind_id 取业主
            $data_order['uid'] = $now_user_info['uid'];
            $data_order['bind_id'] = $now_user_info['pigcms_id'];
            // pay_uid 和 pay_bind_id 取当前支付人员信息
            $data_order['pay_uid'] = $this->_uid;
            $data_order['pay_bind_id'] = $login_user_info['pigcms_id'];
            $data_order['village_id'] = $village_id;
            $data_order['time'] = $_SERVER['REQUEST_TIME'];
            $data_order['paid'] = 0;
            $data_order['money'] = I('money');
            $data_order['order_type'] = 'all'; //大于等于两个===>郭先森
            $userinfo = D('User')->get_user($this->_uid);
            $property_info = D('House_village_pay_order')->get_score($data_order, $userinfo);
            $data_order['score_can_use'] = $property_info['use_total_score_count'];
            $data_order['score_can_pay'] = $property_info['use_total_money'];
            $data_order['score_percent'] = $property_info['score_percent'];
            $data_order['score_can_get'] = $property_info['generate_integral'];
            $data_order['order_name'] = '多缴费订单';

            $order_id = D('House_village_pay_order')->data($data_order)->add();
            if ($order_id) {
                foreach ($_POST['all_post'] as $k => $value) {
                    if ($value['money'] > 0) {
                        if ($value['type'] == 'custom_payment') {
                            $data_order['payment_bind_id'] = $value['bind_id'];
                            $data_order['payment_paid_cycle'] = $value['paid_cycle'];
                            $data_order['order_name'] = $value['name'];
                            $data_order['money'] = $value['money'];
                        } else {
                            $data_order['order_name'] = $value['name'];
                            if ($value['type'] == 'property') {
                                $data_order['property_month_num'] = intval($value['property_month_num'] + 0);//==>直接缴费的不要
                                if($data_order['property_month_num'] == 0){
                                    $num = D('House_village_user_bind')->getMonthNum($now_user_info['property_endtime'] + 1, time());
                                    if(date('d',time()) > date('d',$now_user_info['property_endtime'] + 1))
                                        $num+=1;
                                    $data_order['property_month_num'] = $num;
                                }
                                $data_order['money'] = $value['money'] + 0;
                                $data_order['house_size'] = $now_user_info['housesize'] ? $now_user_info['housesize'] : '0.00';
                                $data_order['property_fee'] = $now_user_info['property_fee'] ? $now_user_info['property_fee'] : '0.00';
                                $data_order['floor_type_name'] = $now_user_info['floor_type_name'] ? $now_user_info['floor_type_name'] : '';
                            } else {
                                $data_order['money'] = $value['money'];
                            }
                        }
                        // uid 和 bind_id 取业主
                        $data_order['uid'] = $now_user_info['uid'];
                        $data_order['bind_id'] = $now_user_info['pigcms_id'];
                        // pay_uid 和 pay_bind_id 取当前支付人员信息
                        $data_order['pay_uid'] = $this->_uid;
                        $data_order['pay_bind_id'] = $login_user_info['pigcms_id'];
                        $data_order['village_id'] = $village_id;
                        $data_order['time'] = $_SERVER['REQUEST_TIME'];
                        $data_order['paid'] = 0;
                        $data_order['order_type'] = $value['type'];


                        $use_total_score_count = 0;
                        $generate_integral = 0;
                        $userinfo = D('User')->get_user($this->_uid);
                        $property_info = D('House_village_pay_order')->get_score($data_order, $userinfo);
                        $use_total_score_count += $property_info['use_total_score_count'];
                        $generate_integral += $property_info['generate_integral'];
                        $data_order['score_can_use'] = $property_info['use_total_score_count'];
                        $data_order['score_can_pay'] = $property_info['use_total_money'];
                        $data_order['score_percent'] = $property_info['score_percent'];
                        $data_order['score_can_get'] = $property_info['generate_integral'];
                        $data_order['fid'] = $order_id;//支付总账单生成一个fid
                        D('House_village_pay_order')->data($data_order)->add();
                    } else {
                        $use_total_score_count = 0;
                        $generate_integral = 0;
                    }

                }
                $score_data['score'] = $use_total_score_count;
                $score_data['desc'] = "缴纳缴纳总费用" . I('money') . C('config.Currency_txt') . " 支出积分";
                $score_data['generate_integral'] = $generate_integral;
                $score_data['generate_integral_desc'] = "缴纳总费用" . I('money') . C('config.Currency_txt') . " 增加积分";
                $arr = [];
                // $arr['order_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=pay_order&order_id=' . $order_id . '&village_id=' . $village_id . '&score=' . $score_data['score'] . '&desc=' . $score_data['desc'] . '&generate_integral=' . $score_data['generate_integral'] . '&generate_integral_desc=' . $score_data['generate_integral_desc'];
                // $this->returnCode(0, $arr);


                //添加到订单，直接支付
                $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
                $pay_order_param = array(
                    'business_type' => 'house_village_pay',
                    'business_id' => $now_order['order_id'],
                    'order_name' => $now_order['order_name'],
                    'uid' => $now_order['uid'],
                    'total_money' => $now_order['money'],
                    'wx_cheap' => 0,
                );
                if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                    $pay_order_param['is_own'] = 5;
                } else {
                    $pay_order_param['is_own'] = 4;

                }

                $plat_order_result = D('Plat_order')->add_order($pay_order_param);
                if ($plat_order_result['error_code']) {
                    $this->returnCodeError($plat_order_result['error_msg']);
                }

                $base_url = D('House_village')->base_url;
                $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
                $arr['type'] = 'plat';
                $arr['order_id'] = $plat_order_result['order_id'];
                //$arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/pay/check?order_id=' . $plat_order_result['order_id'] . '&order_type=village_pay';
                $arr['order_type'] = 'plat';
                $arr['order_id'] = $plat_order_result['order_id'];
                $this->returnCode(0, $arr);

            } else {
                $this->returnCode('40000002');

            }
        } else {
            foreach ($_POST['all_post'] as $k => $value) {
                if ($value['money'] > 0) {
                    if ($value['type'] == 'custom_payment') {
                        $data_order['payment_bind_id'] = $value['bind_id'];
                        $data_order['payment_paid_cycle'] = $value['paid_cycle'];
                        $data_order['order_name'] = $value['name'];
                        $data_order['money'] = $value['money'];
                    } else {
                        $data_order['order_name'] = $value['name'];
                        if ($value['type'] == 'property') {
                            $data_order['property_month_num'] = intval($value['property_month_num'] + 0);//==>直接缴费的不要
                            if($data_order['property_month_num'] == 0){
                                $num = D('House_village_user_bind')->getMonthNum($now_user_info['property_endtime'] + 1, time());
                                if(date('d',time()) > date('d',$now_user_info['property_endtime'] + 1))
                                    $num+=1;
                                $data_order['property_month_num'] = $num;
                            }
                            $data_order['money'] = $value['money'] + 0;
                            $data_order['house_size'] = $now_user_info['housesize'] ? $now_user_info['housesize'] : '0.00';
                            $data_order['property_fee'] = $now_user_info['property_fee'] ? $now_user_info['property_fee'] : '0.00';
                            $data_order['floor_type_name'] = $now_user_info['floor_type_name'] ? $now_user_info['floor_type_name'] : '';
                        } else {
                            $data_order['money'] = $value['money'];
                        }
                    }
                    // uid 和 bind_id 取业主
                    $data_order['uid'] = $now_user_info['uid'];
                    $data_order['bind_id'] = $now_user_info['pigcms_id'];
                    // pay_uid 和 pay_bind_id 取当前支付人员信息
                    $data_order['pay_uid'] = $this->_uid;
                    $data_order['pay_bind_id'] = $login_user_info['pigcms_id'];
                    $data_order['village_id'] = $village_id;
                    $data_order['time'] = $_SERVER['REQUEST_TIME'];
                    $data_order['paid'] = 0;
                    $data_order['order_type'] = $value['type'];


                    $use_total_score_count = 0;
                    $generate_integral = 0;
                    $userinfo = D('User')->get_user($this->_uid);
                    $property_info = D('House_village_pay_order')->get_score($data_order, $userinfo);
                    $use_total_score_count += $property_info['use_total_score_count'];
                    $generate_integral += $property_info['generate_integral'];
                    $data_order['score_can_use'] = $property_info['use_total_score_count'];
                    $data_order['score_can_pay'] = $property_info['use_total_money'];
                    $data_order['score_percent'] = $property_info['score_percent'];
                    $data_order['score_can_get'] = $property_info['generate_integral'];

                    $order_id = D('House_village_pay_order')->data($data_order)->add();
                } else {
                    $use_total_score_count = 0;
                    $generate_integral = 0;
                }

            }
            $score_data['score'] = $use_total_score_count;
            $score_data['desc'] = "缴纳缴纳总费用" . I('money') . C('config.Currency_txt') . " 支出积分";
            $score_data['generate_integral'] = $generate_integral;
            $score_data['generate_integral_desc'] = "缴纳总费用" . I('money') . C('config.Currency_txt') . " 增加积分";
            $arr = [];
            // $arr['order_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=pay_order&order_id=' . $order_id . '&village_id=' . $village_id . '&score=' . $score_data['score'] . '&desc=' . $score_data['desc'] . '&generate_integral=' . $score_data['generate_integral'] . '&generate_integral_desc=' . $score_data['generate_integral_desc'];
            // $this->returnCode(0, $arr);
            //添加到订单，直接支付
            $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $pay_order_param = array(
                'business_type' => 'house_village_pay',
                'business_id' => $now_order['order_id'],
                'order_name' => $now_order['order_name'],
                'uid' => $now_order['uid'],
                'total_money' => $now_order['money'],
                'wx_cheap' => 0,
            );
            if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                $pay_order_param['is_own'] = 5;
            } else {
                $pay_order_param['is_own'] = 4;

            }

            $plat_order_result = D('Plat_order')->add_order($pay_order_param);
            if ($plat_order_result['error_code']) {
                $this->returnCodeError($plat_order_result['error_msg']);
            }
            $base_url = D('House_village')->base_url;
            $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
            $arr['type'] = 'plat';
            $arr['order_id'] = $plat_order_result['order_id'];
            //$arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/pay/check?order_id=' . $plat_order_result['order_id'] . '&order_type=village_pay';
            $arr['order_type'] = 'plat';
            $arr['order_id'] = $plat_order_result['order_id'];
            $this->returnCode(0, $arr);
        }


    }

    //未缴列表
    public function property_unpaid_pay_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pay_type = I('pay_type', 'property');
        $pay_name = $this->pay_list_type[$pay_type];//缴费类型

        $now_village = $this->get_village($village_id);
        $arr = [];
        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息
        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }
        if($now_user_info['vacancy_id']){
            $date_month = M('House_village_property_standard_bind')
                ->join('AS sb LEFT JOIN '.C('DB_PREFIX').'house_village_property_standard AS s ON s.id = sb.standard_id')
                ->where(['sb.pigcms_id'=>$now_user_info['vacancy_id'],'is_del'=>1])
                ->getField('s.date_month');
            if(!empty($date_month)){
                $date_month = unserialize($date_month);
                $property_fee = array();
                foreach ($date_month as $k1=>$v1){
                    $property_fee[] = $v1['price'].'元/平方米/月--'.$v1['date_month'];
                }
            }else{
                $property_fee = array();
            }
        }else{
            $property_fee = array();
        }
        // 楼层信息
        $now_floor = D('House_village_floor')->get_floor_info($now_user_info['floor_id']);
        $dataList = [];
        switch ($pay_type) {
            case 'property'://物业费
                // 计算欠缴物业费
                if ($now_user_info['property_endtime'] && $now_user_info['property_endtime'] < time()) {
                    $standard_id = M('House_village_property_standard_bind')->where(['pigcms_id'=>$now_user_info['vacancy_id'],'is_del'=>1])->field('standard_id')->find();
                    if(!$standard_id['standard_id']){
                        $property_price = 0;
                    }else{
                        $date = M('House_village_property_standard')->where(['id'=>$standard_id['standard_id']])->field('date_month')->find();
                        $num = D('House_village_user_bind')->getMonthNum($now_user_info['property_endtime'] + 1, time());
                        if(date('d',time()) > date('d',$now_user_info['property_endtime'] + 1))
                            $num+=1;
                        $start_time = strtotime(date('Y-m',$now_user_info['property_endtime']));
                        $dateMonth[] = $start_time;
                        for ($i=1;$i<$num;$i++){
                            $dateMonth[] = strtotime("+ $i month",$start_time);
                        }
                        $property_price = $this->property_price($dateMonth,unserialize($date['date_month']),$now_user_info['housesize']);
                    }
                }
                $menus_list[0] = array(
                    'name' => '收费项目',
                    'value' => '物业费',
                );
                $menus_list[1] = array(
                    'name' => '收费地址',
                    'value' => $now_user_info['address'],
                );
                $menus_list[2] = array(
                    'name' => '本次应收',
                    'value' => round(floatval($property_price), 2) . C('config.Currency_txt'),
                );
                if ($now_floor['property_fee'] != 0) {
                    $menus_list[3] = array(
                        'name' => '单价',
                        'type'=>1,
                        'value' => round($property_fee,4),
                    );
                } else {
                    $menus_list[3] = array(
                        'name' => '单价',
                        'type'=>1,
                        'value' => round($property_fee,4),
                    );
                }
                $menus_list[4] = array(
                    'name' => '面积',
                    'value' => round($now_user_info['housesize'],4),
                );
                $menus_list[5] = array(
                    'name' => '服务时间',
                    'value' => date('Y-m-d', $now_user_info['property_starttime']) . '至' . date('Y-m-d', $now_user_info['property_endtime']),
                );

                $dataList[] = $menus_list;
                if($property_price == 0){
                    $arr['money'] = 0 . C('config.Currency_txt');
                }else{
                    $arr['money'] = round(floatval($property_price), 2) . C('config.Currency_txt');
                }
                if ($pay_type != 'custom_payment') {
                    $arr['image'] = $this->config['site_url'] . "/static/images/house/" . $pay_type . ".png";
                }
                $arr['pay_type_name'] = $pay_name;
                break;
            case 'water': //水费
                $where['water_price'] = array('neq', 0);
                $where['order_id'] = array('eq', 0);
                $where['add_time'] = array('egt', 1620904308);
                $order_list = D('House_village_user_paylist')->field('`ydate`,`mdate`,`use_water` AS `use`,`water_price` AS `price`,`add_time`,`type`')->where(array('usernum' => $now_user_info['usernum']))->where($where)->order('`pigcms_id` DESC')->select();
                $money = $now_user_info['water_price'];
                if($now_user_info['vacancy_id']) {
                    $return_data = $this->meterReading($now_user_info['vacancy_id'],$village_id,$pigcms_id,$pay_type);
                }
                foreach ($order_list as $k => $v) {
                    $menus_list = array();
                    $menus_list[0] = array(
                        'name' => '收费项目',
                        'value' => '水费',
                    );
                    $menus_list[1] = array(
                        'name' => '收费地址',
                        'value' => $now_user_info['address'],
                    );
                    if ($v['type'] == 1) {
                        $menus_list[2] = array(
                            'name' => '修改时间',
                            'value' => date('Y-m',$v['add_time'])
                        );
                    }elseif($v['type'] == 0){
                        $menus_list[2] = array(
                            'name' => '账单时间',
                            'value' => $v['ydate'] . '-' . $v['mdate'],
                        );
                    }
                    if($v['type'] == 1){
                        $menus_list[3] = array(
                            'name' => '修改金额',
                            'value' => round($v['price'],4). C('config.Currency_txt'),
                        );
                    }else{
                        $menus_list[3] = array(
                            'name' => '本次应收',
                            'value' => round($v['price'],4) . C('config.Currency_txt'),
                        );
                    }

                    if ($now_floor['water_fee'] != 0) {
                        $menus_list[4] = array(
                            'name' => '单价',
                            'value' => round($now_floor['water_fee'],4). C('config.Currency_txt'),
                        );
                    } else {
                        $menus_list[4] = array(
                            'name' => '单价',
                            'value' => round($now_village['water_price'],4). C('config.Currency_txt'),
                        );
                    }
                    if($return_data) {
                        $menus_list[5] = array(
                            'name' => '用量',
                            'value' => round($return_data['dosage'],4),
                        );
                        $menus_list[6] = array(
                            'name' => '公摊',
                            'value' => round($return_data['pool_ammeter'],4),
                        );
                        $menus_list[7] = array(
                            'name' => '倍率',
                            'value' => $return_data['rate'],
                        );
                        $menus_list[8] = array(
                            'name' => '操作状态',
                            'value' => '手动操作',
                        );
                        $menus_list[9] = array(
                            'name' => '修改人',
                            'value' => '小区管理人员',
                        );
                    }else {
                        if (intval($v['type']) <= 0) {
                            $menus_list[5] = array(
                                'name' => '用量',
                                'value' => round($v['use'],4),
                            );
                        } else {
                            $menus_list[5] = array(
                                'name' => '操作状态',
                                'value' => '手动操作',
                            );
                            $menus_list[6] = array(
                                'name' => '修改人',
                                'value' => '小区管理人员',
                            );
                        }
                    }
                    $dataList[] = $menus_list;

                }
                $arr['money'] = $money . C('config.Currency_txt');
                if ($pay_type != 'custom_payment') {
                    $arr['image'] = $this->config['site_url'] . "/static/images/house/" . $pay_type . ".png";
                }
                $arr['pay_type_name'] = $pay_name;
                break;
            case 'electric'://电费
                $where['electric_price'] = array('neq', 0);
                $where['order_id'] = array('eq', 0);
                $where['add_time'] = array('egt', 1620904308);
                $order_list = D('House_village_user_paylist')->field('`ydate`,`mdate`,`use_electric` AS `use`,`electric_price` AS `price`,`add_time`,`type`')->where(array('usernum' => $now_user_info['usernum']))->where($where)->order('`pigcms_id` DESC')->select();
                $money = $now_user_info['electric_price'];
                if($now_user_info['vacancy_id']) {
                    $return_data = $this->meterReading($now_user_info['vacancy_id'],$village_id,$pigcms_id,$pay_type);
                }
                foreach ($order_list as $k => $v) {
                    $menus_list = array();
                    $menus_list[0] = array(
                        'name' => '收费项目',
                        'value' => '电费 ',
                    );
                    $menus_list[1] = array(
                        'name' => '收费地址',
                        'value' => $now_user_info['address'],
                    );
                    if ($v['type'] == 1) {
                        $menus_list[2] = array(
                            'name' => '修改时间',
                            'value' => date('Y-m', $v['add_time']),
                        );
                    } else {
                        $menus_list[2] = array(
                            'name' => '账单时间',
                            'value' => $v['ydate'] . '-' . $v['mdate'],
                        );
                    }

                    if($v['type'] == 1){
                        $menus_list[3] = array(
                            'name' => '修改金额',
                            'value' => round($v['price'],4) . C('config.Currency_txt'),
                        );
                    }else{
                        $menus_list[3] = array(
                            'name' => '本次应收',
                            'value' => $v['price'] . C('config.Currency_txt'),
                        );
                    }
                    if ($now_floor['electric_fee'] != 0) {
                        $menus_list[4] = array(
                            'name' => '单价',
                            'value' => round($now_floor['electric_fee'],4).C('config.Currency_txt'),
                        );
                    } else {
                        $menus_list[4] = array(
                            'name' => '单价',
                            'value' => round($now_village['electric_price'],4).C('config.Currency_txt'),
                        );
                    }
                    if($return_data) {
                        $menus_list[5] = array(
                            'name' => '用量',
                            'value' => round($return_data['dosage'],4),
                        );
                        $menus_list[6] = array(
                            'name' => '公摊',
                            'value' => round($return_data['pool_ammeter'],4),
                        );
                        $menus_list[7] = array(
                            'name' => '倍率',
                            'value' => $return_data['rate'],
                        );
                        $menus_list[8] = array(
                            'name' => '操作状态',
                            'value' => '手动操作',
                        );
                        $menus_list[9] = array(
                            'name' => '修改人',
                            'value' => '小区管理人员',
                        );
                    }else {
                        if (intval($v['type']) <= 0) {
                            $menus_list[5] = array(
                                'name' => '用量',
                                'value' => round($v['use'],2),
                            );
                        } else {
                            $menus_list[5] = array(
                                'name' => '操作状态',
                                'value' => '手动操作',
                            );
                            $menus_list[6] = array(
                                'name' => '修改人',
                                'value' => '小区管理人员',
                            );
                        }
                    }
                    $dataList[] = $menus_list;

                }
                $arr['money'] = $money . C('config.Currency_txt');
                if ($pay_type != 'custom_payment') {
                    $arr['image'] = $this->config['site_url'] . "/static/images/house/" . $pay_type . ".png";
                }
                $arr['pay_type_name'] = $pay_name;
                break;
            case 'gas': //燃气
                $where['gas_price'] = array('neq', 0);
                $where['order_id'] = array('eq', 0);
                $where['add_time'] = array('egt', 1620904308);
                $order_list = D('House_village_user_paylist')->field('`ydate`,`mdate`,`use_gas` AS `use`,`gas_price` AS `price`,add_time,type')->where(array('usernum' => $now_user_info['usernum']))->where($where)->order('`pigcms_id` DESC')->select();
                $money = $now_user_info['gas_price'];
                if($now_user_info['vacancy_id']) {
                    $return_data = $this->meterReading($now_user_info['vacancy_id'],$village_id,$pigcms_id,$pay_type);
                }
                foreach ($order_list as $k => $v) {
                    $menus_list = array();
                    $menus_list[0] = array(
                        'name' => '收费项目',
                        'value' => '燃气费',
                    );
                    $menus_list[1] = array(
                        'name' => '收费地址',
                        'value' => $now_user_info['address'],
                    );
                    if ($v['type'] == 1) {
                        $menus_list[2] = array(
                            'name' => '修改时间',
                            'value' => date('Y-m', $v['add_time']),
                        );
                    } else {
                        $menus_list[2] = array(
                            'name' => '账单时间',
                            'value' => $v['ydate'] . '-' . $v['mdate'],
                        );
                    }

                    if($v['type'] == 1){
                        $menus_list[3] = array(
                            'name' => '修改金额',
                            'value' => round($v['price'],4) . C('config.Currency_txt'),
                        );
                    }else{
                        $menus_list[3] = array(
                            'name' => '本次应收',
                            'value' => round($v['price'],4) . C('config.Currency_txt'),
                        );
                    }
                    if ($now_floor['gas_fee'] != 0) {
                        $menus_list[4] = array(
                            'name' => '单价',
                            'value' => round($now_floor['gas_fee'],4). C('config.Currency_txt'),
                        );
                    } else {
                        $menus_list[4] = array(
                            'name' => '单价',
                            'value' => round($now_village['gas_price'],4). C('config.Currency_txt'),
                        );
                    }
                    if($return_data) {
                        $menus_list[5] = array(
                            'name' => '用量',
                            'value' => round($return_data['dosage'],4),
                        );
                        $menus_list[6] = array(
                            'name' => '公摊',
                            'value' => round($return_data['pool_ammeter'],4),
                        );
                        $menus_list[7] = array(
                            'name' => '倍率',
                            'value' => $return_data['rate'],
                        );
                        $menus_list[8] = array(
                            'name' => '操作状态',
                            'value' => '手动操作',
                        );
                        $menus_list[9] = array(
                            'name' => '修改人',
                            'value' => '小区管理人员',
                        );
                    }else {
                        if (intval($v['type']) <= 0) {
                            $menus_list[5] = array(
                                'name' => '用量',
                                'value' => round($v['use'],4),
                            );
                        } else {
                            $menus_list[5] = array(
                                'name' => '操作状态',
                                'value' => '手动操作',
                            );
                            $menus_list[6] = array(
                                'name' => '修改人',
                                'value' => '小区管理人员',
                            );
                        }
                    }

                    $dataList[] = $menus_list;

                }
                $arr['money'] = $money . C('config.Currency_txt');
                if ($pay_type != 'custom_payment') {
                    $arr['image'] = $this->config['site_url'] . "/static/images/house/" . $pay_type . ".png";
                }
                $arr['pay_type_name'] = $pay_name;
                break;
            case 'park'://停车
                $where['park_price'] = array('neq', 0);
                $where['order_id'] = array('eq', 0);
                $where['add_time'] = array('egt', 1620904308);
                $order_list = D('House_village_user_paylist')->field('`ydate`,`mdate`,`park_price` AS `price`,add_time,type')->where(array('usernum' => $now_user_info['usernum']))->where($where)->order('`pigcms_id` DESC')->select();
                $money = $now_user_info['park_price'];
                foreach ($order_list as $k => $v) {
                    $menus_list = array();
                    if ($v['type'] == 1) {
                        $menus_list[0] = array(
                            'name' => '账单时间',
                            'value' => date('Y-m', $v['add_time']),
                        );
                    } else {
                        $menus_list[0] = array(
                            'name' => '账单时间',
                            'value' => $v['ydate'] . '-' . $v['mdate'],
                        );
                    }

                    $menus_list[1] = array(
                        'name' => '本次应收',
                        'value' => round($v['price'],4) . C('config.Currency_txt'),
                    );
                    if ($now_floor['park_fee'] != 0) {
                        $menus_list[2] = array(
                            'name' => '单价',
                            'value' => round($now_floor['park_fee'],4). C('config.Currency_txt'),
                        );
                    } else {
                        $menus_list[2] = array(
                            'name' => '单价',
                            'value' => round($now_village['park_price'],4). C('config.Currency_txt'),
                        );
                    }
                    $menus_list[3] = array(
                        'name' => '面积',
                        'value' => round($now_user_info['housesize'],4),
                    );

                    $dataList[] = $menus_list;

                }
                $arr['money'] = $money . C('config.Currency_txt');
                if ($pay_type != 'custom_payment') {
                    $arr['image'] = $this->config['site_url'] . "/static/images/house/" . $pay_type . ".png";
                }
                $arr['pay_type_name'] = $pay_name;
                break;
            case 'custom_payment'://自定义

                $payment_info = D('')->table(array(C('DB_PREFIX').'house_village_payment_standard_bind'=>'psb', C('DB_PREFIX').'house_village_payment_standard'=>'ps', C('DB_PREFIX').'house_village_payment'=>'p'))->where("psb.bind_id= '".I('bind_id')."' AND p.payment_id = psb.payment_id AND ps.standard_id = psb.standard_id")->find();

                /***
                 *  重新计算
                 */
                $cycle_type = array('Y' => 'year', 'M' => 'month', 'D' => 'day');
                $end_time = strtotime(date('Y-m-d', $payment_info['start_time']) . '+' . $payment_info['pay_cycle'] * $payment_info['paid_cycle'] . $cycle_type[$payment_info['cycle_type']]);
                if ($end_time < time()) {
                    $num = D('House_village_user_bind')->getTimeNum($end_time, time(), $payment_info['cycle_type']);
                    $num = ceil($num / $payment_info['pay_cycle']);
                    $num = min($num, $payment_info['cycle_sum']);

                    if ($payment_info['pay_type'] == 1) {
                        $payment_info['price'] = round($payment_info['pay_money'] * $num, 2);
                    } else {
                        $payment_info['price'] = round($payment_info['pay_money'] * $num * $payment_info['metering_mode_val'], 2);
                    }
                } else {
                    $payment_info['price'] = 0;

                }
                /**
                 *
                 */
//                if($payment_info['pay_type'] == 2){
//                    $payment_info['price'] = round($payment_info['metering_mode_val']*$payment_info['pay_money'],2);
//                }else{
//                    $payment_info['price'] = round($payment_info['pay_money'],2);
//                }

                if ($payment_info['position_id']) { //车位缴费
                    $position_info = D('')->table(array(C('DB_PREFIX').'house_village_parking_position'=>'p', C('DB_PREFIX').'house_village_parking_garage'=>'g'))->where("p.position_id= '".$payment_info['position_id']."' AND p.garage_id = g.garage_id")->find();
                    if ($position_info['garage_num']) {
                        $payment_info['payment_name'] = $payment_info['payment_name'].'('.$position_info['garage_num'].'-'.$position_info['position_num'].')';
                    }
                }

                // 计算结束时间
                $cycle_type = array('Y'=>'year', 'M'=>'month', 'D'=>'day');
                $payment_info['end_time'] = strtotime(date('Y-m-d',$payment_info['start_time']).'+'.$payment_info['cycle_sum']*$payment_info['pay_cycle'].$cycle_type[$payment_info['cycle_type']]);

                $cycle_type = array(
                    'Y' => '年',
                    'M' => '月',
                    'D' => '日',
                );
                $menus_list[0] = array(
                    'name' => '收费项目',
                    'value' => $payment_info['payment_name'],
                );
                $menus_list[1] = array(
                    'name' => '缴费金额',
                    'value' => $payment_info['price'],
                );
                $menus_list[2] = array(
                    'name' => '缴费地址',
                    'value' => $now_user_info['address'],
                );

                if ($payment_info['pay_type'] == 1) {
                    $menus_list[3] = array(
                        'name' => '计算公式',
                        'value' => '固定费用',
                    );
                } elseif ($payment_info['pay_type'] == 2) {
                    $menus_list[3] = array(
                        'name' => '计算公式',
                        'value' => '按单价*数量',
                    );
                }
                $menus_list[4] = array(
                    'name' => '计算周期',
                    'value' => $payment_info['pay_cycle'] . $cycle_type[$payment_info['cycle_type']] . '/周期',
                );
                $menus_list[5] = array(
                    'name' => '服务时间',
                    'value' => date('Y-m-d', $payment_info['start_time']) . '至' . date('Y-m-d', $payment_info['end_time']),
                );
                $menus_list[6] = array(
                    'name' => '已缴周期',
                    'value' => $payment_info['paid_cycle'],
                );

                $dataList[] = $menus_list;
                $arr['money'] = $payment_info['price'] . C('config.Currency_txt');
                if ($pay_type == 'custom_payment') {
                    $arr['image'] = replace_file_domain($payment_info['pay_icon']);
                }
                break;
                die;
                $where = [];
                $where['bind_id'] = $pigcms_id;
                $where['village_id'] = $village_id;
                $where['payment_bind_id'] = I('bind_id');
                $where['order_id'] = array('eq', 0);
                $money = 0;
                $order_list = M('House_village_payment_standard_unpaid')->where($where)->select();
                foreach ($order_list as $k => $v) {
                    $menus_list = array();
                    $money += $v['money'];
                    $payment = M('House_village_payment')->field('payment_name')->where(array('payment_id' => $v['payment_id']))->find();
                    $payment_standard = M('house_village_payment_standard')->where(array('payment_id' => $v['payment_id'], 'village_id' => $village_id))->find();
                    $payment_standard_bind = M('House_village_payment_standard_bind')->where(array('pigcms_id' => $pigcms_id, 'village_id' => $village_id, 'bind_id' => $v['payment_bind_id']))->find();
                    $cycle_type = array(
                        'Y' => '年',
                        'M' => '月',
                        'D' => '日',
                    );
                    $menus_list[0] = array(
                        'name' => '收费项目',
                        'value' => $payment['payment_name'],
                    );
                    $menus_list[1] = array(
                        'name' => '缴费金额',
                        'value' => $v['money'],
                    );
                    $menus_list[2] = array(
                        'name' => '缴费地址',
                        'value' => $now_user_info['address'],
                    );
                    $menus_list[3] = array(
                        'name' => '账单时间',
                        'value' => date('Y-m-d H:i', $v['add_time']),
                    );
                    if ($payment_standard['pay_type'] == 1) {
                        $menus_list[4] = array(
                            'name' => '计算公式',
                            'value' => '固定费用',
                        );
                    } elseif ($payment_standard['pay_type'] == 2) {
                        $menus_list[4] = array(
                            'name' => '计算公式',
                            'value' => '按单价*数量',
                        );
                    }
                    $menus_list[5] = array(
                        'name' => '计算周期',
                        'value' => $payment_standard['pay_cycle'] . $cycle_type[$payment_standard['cycle_type']] . '/周期',
                    );
                    $menus_list[6] = array(
                        'name' => '服务时间',
                        'value' => date('Y-m-d', $payment_standard_bind['start_time']) . '至' . date('Y-m-d', $payment_standard_bind['end_time']),
                    );
                    $menus_list[7] = array(
                        'name' => '已缴周期',
                        'value' => $payment_standard_bind['paid_cycle'],
                    );
                    if ($payment_standard['pay_type'] == 2) {
                        if ($payment_standard['metering_mode_type'] == 1) {
                            $menus_list[8] = array(
                                'name' => '计量方式',
                                'value' => '房内面积(' . $now_user_info['housesize'] . ')',
                            );
                        } elseif ($payment_standard['metering_mode_type'] == 2) {
                            $menus_list[8] = array(
                                'name' => '计量方式',
                                'value' => $payment_standard['metering_mode'] . '(' . $payment_standard_bind['metering_mode_val'] . ')',
                            );
                        } elseif ($payment_standard['metering_mode_type'] == 3) {
                            if ($payment_standard_bind['position_id']) {
                                $opsition_info = D('House_village_parking_position')->get_one(array('position_id' => $payment_standard_bind['position_id']));
                                $position_area = $opsition_info['position_area'];
                            } else {
                                $position_area = '无';
                            }
                            $menus_list[8] = array(
                                'name' => '计量方式',
                                'value' => '车内面积(' . $position_area . ')',
                            );
                        }

                    }

                    $dataList[] = $menus_list;
                }
                $arr['money'] = $money . C('config.Currency_txt');
                if ($pay_type == 'custom_payment') {
                    $arr['image'] = file_domain() . $payment_standard['pay_icon'];
                }
                break;
        }

        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);

    }
    public function meterReading($vacancy_id,$village_id,$pigcms_id,$type)
    {
        $map = [];
        $map['r.room_id'] =$vacancy_id;
        $map['r.village_id'] =$village_id;
        $map['r.user_bind_id'] = $pigcms_id;
        if($type =='water')
        {
            $map['c.cate_name'] = '水费';
        }elseif($type =='electric') {
            $map['c.cate_name'] = '电费';
        }else{
            $map['c.cate_name'] = '燃气费';
        }

        $left_join = 'left join '.C('DB_PREFIX').'meter_read_cate as c on r.cate_id=c.id';
        $meter_record= D('Meter_read_record')->alias('r')->join($left_join)->where($map)
            ->field('r.id,r.rate,r.pool_ammeter,r.start_num,r.end_num')
            ->order('id desc')->find();
        if(!$meter_record){
            $map = [];
            $map['layer_num'] = $vacancy_id;
            $map['village_id'] = $village_id;
            if($type =='water')
            {
                $map['charge_name'] = '水费';
            }elseif($type =='electric') {
                $map['charge_name'] = '电费';
            }else{
                $map['charge_name'] = '燃气费';
            }
            $meter_reading = D('House_village_meter_reading')->where($map)->field('id,start_ammeter,last_ammeter,rate,pool_ammeter')->order('id desc')->find();
            $data['rate'] = $meter_reading['rate'];
            $data['pool_ammeter'] = $meter_reading['pool_ammeter'];
            $data['dosage'] = $meter_reading['last_ammeter']-$meter_reading['start_ammeter'];
        }else{
            $data['rate'] = $meter_record['rate'];
            $data['pool_ammeter'] = $meter_record['pool_ammeter'];
            $data['dosage'] = $meter_record['end_num']-$meter_record['start_num'];
        }
        return $data;
    }
    public function new_park_list()
    {
//        $this->_uid = 1358722;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//业主id
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $dataList = [];
        $bind_car = D('House_village_bind_car')->where(array('village_id'=>$village_id,'user_id'=>$pigcms_id))->select();
        if($bind_car){
            $bind_car_data = array();
            foreach($bind_car as $k=>$v){
                $bind_car_data[] = $v['car_id'];
            }
            $where['car_id'] = array('in',$bind_car_data);
            $where['village_id'] = $village_id;
            $parking_car = D('House_village_parking_car')->where($where)->select();
            $park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
            if($parking_car){
                foreach($parking_car as $kk=>$vv){
                    $list = array();
                    $list['car_id'] = $vv['car_id'];
                    $list['village_id'] = $vv['village_id'];
                    $list['car_number'] = $vv['province'].$vv['car_number'];
                    $list['end_time'] = $vv['end_time'] ? date('Y-m-d',$vv['end_time']):'无';
                    $parking_position = D('House_village_parking_position')->where(array('position_id'=>$vv['car_position_id']))->find();
                    if($parking_position){
                        $list['position_pattern'] = $parking_position['position_pattern'];
                        $list['position_num'] = $parking_position['position_num'];
                    }else{
                        $list['position_pattern'] = 0;
                        $list['position_num'] = '';
                    }
                    $list['car_position_id'] = $vv['car_position_id'];//车位号
                    $list['store_value_car_type'] = $vv['store_value_car_type'];//储值车收费类型
                    $list['temporary_car_type'] = $vv['temporary_car_type'];//临时车收费类型
                    if($park_config['is_park_month_type'] == 1){
                        $list['is_park_month_type'] = 1;
                    }else{
                        $list['is_park_month_type'] = 0;
                    }

                    ## 电瓶车不展示充值按钮
                    if($park_config['is_temporary_park_type'] == 1 && $vv['car_type'] == '0'){
                        $list['is_temporary_park_type'] = 1;
                    }else{
                        $list['is_temporary_park_type'] = 0;
                    }

                    $dataList[] = $list;
                }
            }
        }
        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);
    }


    public function village_park_month_pay_1()
    {
//        $this->_uid = 1358722;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $car_id = I('car_id', '');
        if (empty($car_id)) {
            $this->returnCodeError('车辆id不存在');
        }
        $arr = [];
        $where['car_id'] = $car_id;
        $where['village_id'] = $village_id;
        $parking_car = D('House_village_parking_car')->where($where)->find();
        if(empty($parking_car)){
            $arr['car_info'] = [];
        }
        $info['car_number'] = $parking_car['province'].$parking_car['car_number'];
        $info['end_time'] = $parking_car['end_time'] ? date('Y-m-d',$parking_car['end_time']):'无';
        $parking_position = D('House_village_parking_position')->where(array('position_id'=>$parking_car['car_position_id']))->find();
        $info['position_num'] = $parking_position['position_num'];//车位
        $parking_garage = D('House_village_parking_garage')->where(array('garage_id'=>$parking_position['garage_id']))->find();
        $info['garage_num'] = $parking_garage['garage_num'];//车库
        $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        $info['village_name'] = $house_village['village_name'];
        $arr['info'] = $info;
        $house_village_config = D('House_village_park_config')->where(array('village_id'=>$village_id))->find();

        if (!isset($parking_position['month_charge_type'])||empty($parking_position['month_charge_type'])){
            $month_charge_type=0;
        }else{
            $month_charge_type= $parking_position['month_charge_type'];
        }
        $database_house_village_park = D('House_village_park');
        $where_park['village_id'] = $village_id;
        $where_park['status'] = 1;
        $where_park['park_month_id'] =$month_charge_type;
        $where_park['park_sys_type'] = $house_village_config['park_sys_type'];
        $village_park_list = $database_house_village_park->where(array($where_park))->select();
      //  print_r($database_house_village_park->_sql());exit;
        $dataList = array();
        foreach($village_park_list as $k=>$v){
            if($k== 0){
                $list['select_status'] = true;
            }else{
                $list['select_status'] = false;
            }
            if ($v['park_month_num']) {
                $list['park_month_num_desc'] = $v['park_month_num'] . "个月";
            }
            if ($v['presented_park_month_num'] > 0) {
                $list['presented_park_month_num_desc'] = "送" . $v['presented_park_month_num'] . "个月";
            } else {
                $list['presented_park_month_num_desc'] = "";
            }
            $list['park_month_num'] = $v['park_month_num'];
            $list['presented_park_month_num'] = $v['presented_park_month_num'];
            if ($v['diy_type'] == 1) {
                $list['diy_content'] = $v['diy_content'];
            }
            $list['id'] = $v['id'];
            $list['village_id'] = $v['village_id'];
            $list['park_month_price'] = $v['park_month_price'];
            $dataList[] = $list;
        }
        if($parking_car['end_time']){//有值
            $end_time = date('Y-m-d',strtotime("+".$village_park_list[0]['park_month_num']+$village_park_list[0]['presented_park_month_num']." month", $parking_car['end_time']));
            $arr['end_time'] =date('Y-m-d',($parking_car['end_time']+1)).'-'.$end_time;
        }else{
            //无值
            $end_time = date('Y-m-d',strtotime("+".$village_park_list[0]['park_month_num']+$village_park_list[0]['presented_park_month_num']." month", time()));
            $arr['end_time'] = date('Y-m-d',time()).'-'.$end_time;//未写完
        }
        if ($village_park_list[0]['diy_type'] == 1) {
            $arr['diy_content'] = $village_park_list[0]['diy_content']?$village_park_list[0]['diy_content']:'';
        }
        $arr['totle_price'] = $village_park_list[0]['park_month_price']?$village_park_list[0]['park_month_price']:'';
        $arr['dataList'] = $dataList;
        if($dataList[0]['select_status'] == true){
            $arr['status'] = 0;
        }else{
            $arr['status'] = 1;
        }


        $this->returnCode(0, $arr);
    }
    public function village_park_month_pay()
    {
//        $this->_uid = 1358722;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $car_id = I('car_id', '');
        if (empty($car_id)) {
            $this->returnCodeError('车辆id不存在');
        }
        $arr = [];
        $where['car_id'] = $car_id;
        $where['village_id'] = $village_id;
        $parking_car = D('House_village_parking_car')->where($where)->find();
        if(empty($parking_car)){
            $arr['car_info'] = [];
        }
        $info['car_number'] = $parking_car['province'].$parking_car['car_number'];
        $info['end_time'] = $parking_car['end_time'] ? date('Y-m-d',$parking_car['end_time']):'无';
        $parking_position = D('House_village_parking_position')->where(array('position_id'=>$parking_car['car_position_id']))->find();
        $info['position_num'] = $parking_position['position_num'];//车位
        $parking_garage = D('House_village_parking_garage')->where(array('garage_id'=>$parking_position['garage_id']))->find();
        $info['garage_num'] = $parking_garage['garage_num'];//车库
        $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();

        $new_charge_time=D('House_new_charge_time')->where(array('property_id'=>$house_village['property_id']))->find();
        $is_new_effect_time=false;
        if (!empty($new_charge_time) && isset($new_charge_time['take_effect_time']) && $new_charge_time['take_effect_time']){
            $take_effect_time=$new_charge_time['take_effect_time'];
            $nowtime=time();
            if ($nowtime>$take_effect_time) {
                // 设置了生效时间 并且 当前时间大于生效时间 返回true 其他返回false
                $is_new_effect_time= true;
            }
        }
        if(!$is_new_effect_time){
            $this->village_park_month_pay_1();
            exit();
        }
        $info['village_name'] = $house_village['village_name'];
        $arr['info'] = $info;
        $house_village_config = D('House_village_park_config')->where(array('village_id'=>$village_id))->find();

       /* if (!isset($parking_position['month_charge_type'])||empty($parking_position['month_charge_type'])){
            $month_charge_type=0;
        }else{
            $month_charge_type= $parking_position['month_charge_type'];
        }
        $database_house_village_park = D('House_village_park');
        $where_park['village_id'] = $village_id;
        $where_park['status'] = 1;
        $where_park['park_month_id'] =$month_charge_type;
        $where_park['park_sys_type'] = $house_village_config['park_sys_type'];
        $village_park_list = $database_house_village_park->where(array($where_park))->select();*/
        //  print_r($database_house_village_park->_sql());exit;

        $rule_id=D('House_new_charge_standard_bind')->where(array('position_id'=>$parking_car['car_position_id'],'is_del'=>1))->getField('rule_id',true);
        $dataList = array();
        if (!empty($rule_id)){
            $where_park['r.id']=array('in',$rule_id);
            $where_park['r.status']=1;
            $where_park['r.fees_type']=4;
            $where_park['r.village_id'] = $village_id;
            $village_park_list=D('House_new_charge_rule')
                ->join('AS r LEFT JOIN '.C('DB_PREFIX').'house_new_charge_prepaid AS p ON p.charge_rule_id = r.id')
                ->where($where_park)
                ->field('r.*,p.cycle,p.cycle_param,p.give_cycle_type,p.give_cycle_txt,p.give_cycle_datetype')->select();

        }
        if (!empty($village_park_list)){
            foreach($village_park_list as $k=>$v){
                $bind_info=D('House_new_charge_standard_bind')->where(array('position_id'=>$parking_car['car_position_id'],'is_del'=>1,'rule_id'=>$v['id']))->field('*')->find();

                if($k== 0){
                    $list['select_status'] = true;
                }else{
                    $list['select_status'] = false;
                }

                if ($v['charge_valid_type']==1){
                    if ($bind_info['cycle']) {
                        $list['park_month_num_desc'] = $bind_info['cycle'] . "天";
                    }else{
                        $list['park_month_num_desc'] = "1天";
                    }

                }elseif($v['charge_valid_type']==2){
                    if ($bind_info['cycle']) {
                        $list['park_month_num_desc'] = $bind_info['cycle'] . "个月";
                    }else{
                        $list['park_month_num_desc'] = "1个月";
                    }
                }elseif($v['charge_valid_type']==3){
                    if ($bind_info['cycle']) {
                        $list['park_month_num_desc'] = $bind_info['cycle'] . "年";
                    }else{
                        $list['park_month_num_desc'] = "1年";
                    }
                }
                if (!empty($v['give_cycle_type'])||!empty($v['give_cycle_txt'])){
                    $presented_park_month_num=$v['give_cycle_type']?$v['give_cycle_type']:$v['give_cycle_txt'];
                    if ($v['give_cycle_datetype']==1){
                        $list['presented_park_month_num_desc'] = "送" . $presented_park_month_num . "天";
                    }elseif($v['give_cycle_datetype']==2){
                        $list['presented_park_month_num_desc'] = "送" . $presented_park_month_num . "个月";
                    }elseif($v['give_cycle_datetype']==3){
                        $list['presented_park_month_num_desc'] = "送" . $presented_park_month_num . "年";
                    }
                }else{
                    $presented_park_month_num=0;
                    $list['presented_park_month_num_desc'] = "";
                }
                if ($bind_info['cycle']) {
                    $list['park_month_num'] = $bind_info['cycle'];
                }else{
                    $list['park_month_num'] = 1;
                }
                $list['presented_park_month_num'] = $presented_park_month_num;
                $list['id'] = $v['id'];
                $list['village_id'] = $v['village_id'];
                $list['park_month_price'] = $v['unit_price']*$list['park_month_num'];
                $dataList[] = $list;
            }
        }
        if($parking_car['end_time']>time()){//有值
            $parking_car['end_time']=strtotime(date('Y-m-d 23:59:59',$parking_car['end_time']));
            $end_time=$parking_car['end_time'];
        }else{
            //无值
            $end_time =  strtotime(date('Y-m-d 00:00:00'))-1;
        }
        $start_time=$end_time+1;
        if ($village_park_list[0]['charge_valid_type']==1){
            $end_time=$village_park_list[0]['park_month_num']*86400+$parking_car['end_time'];
        }elseif($village_park_list[0]['charge_valid_type']==2){
            $end_time = strtotime("+".$village_park_list[0]['park_month_num']." month", $parking_car['end_time']);

        }elseif($village_park_list[0]['charge_valid_type']==3){
            $end_time = strtotime("+".$village_park_list[0]['park_month_num']." year", $parking_car['end_time']);
        }
        if ($village_park_list[0]['give_cycle_datetype']==1){
            $end_time= $village_park_list[0]['presented_park_month_num']*86400+$end_time;
        }elseif($village_park_list[0]['give_cycle_datetype']==2){
            $end_time = strtotime("+".$village_park_list[0]['presented_park_month_num']." month", $end_time);

        }elseif($village_park_list[0]['give_cycle_datetype']==3){
            $end_time = strtotime("+".$village_park_list[0]['presented_park_month_num']." year", $end_time);
        }
        $arr['end_time'] =date('Y-m-d',$start_time).'到'.date('Y-m-d', $end_time);
        if ($village_park_list[0]['diy_type'] == 1) {
            $arr['diy_content'] = $village_park_list[0]['diy_content']?$village_park_list[0]['diy_content']:'';
        }
        $arr['totle_price'] = $village_park_list[0]['park_month_price']?$village_park_list[0]['park_month_price']:'';
        $arr['dataList'] = $dataList;
        if($dataList[0]['select_status'] == true){
            $arr['status'] = 0;
        }else{
            $arr['status'] = 1;
        }
        $this->returnCode(0, $arr);
    }


    public function select_park_month_pay_1()
    {
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $car_id = I('car_id', '');
        if (empty($car_id)) {
            $this->returnCodeError('车辆id不存在');
        }
        $park_month_id = I('park_month_id', '');
        if (empty($park_month_id)) {
            $this->returnCodeError('充值月租不能为空');
        }
        $arr = [];
        $where['car_id'] = $car_id;
        $where['village_id'] = $village_id;
        $parking_car = D('House_village_parking_car')->where($where)->find();
        if(empty($parking_car)){
            $this->returnCodeError('车辆信息不存在!');
        }
        $database_house_village_park = D('House_village_park');
        $where_park['village_id'] = $village_id;
        $where_park['status'] = 1;
        $where_park['id'] = $park_month_id;
        $village_park_info = $database_house_village_park->where(array($where_park))->find();
        if($parking_car['end_time']>time()){//有值
            $end_time = date('Y-m-d',strtotime("+".$village_park_info['park_month_num']+$village_park_info['presented_park_month_num']." month", $parking_car['end_time']));
            $arr['end_time'] = $end_time;
        }else{
            //无值
            $end_time = date('Y-m-d',strtotime("+".$village_park_info['park_month_num']+$village_park_info['presented_park_month_num']." month", time()));
            $arr['end_time'] = $end_time;//未写完
        }
        if ($village_park_info['diy_type'] == 1) {
            $arr['diy_content'] = $village_park_info['diy_content']?$village_park_info['diy_content']:'';
        }
        $arr['totle_price'] = $village_park_info['park_month_price'];
        $this->returnCode(0, $arr);
    }

    public function select_park_month_pay()
    {
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $car_id = I('car_id', '');
        if (empty($car_id)) {
            $this->returnCodeError('车辆id不存在');
        }
        $rule_id = I('park_month_id', '');
        if (empty($rule_id)) {
            $this->returnCodeError('充值月租不能为空');
        }
        $arr = [];
        $where['car_id'] = $car_id;
        $where['village_id'] = $village_id;
        $parking_car = D('House_village_parking_car')->where($where)->find();
        if(empty($parking_car)){
            $this->returnCodeError('车辆信息不存在!');
        }
        $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();

        $new_charge_time=D('House_new_charge_time')->where(array('property_id'=>$house_village['property_id']))->find();
        $is_new_effect_time=false;
        if (!empty($new_charge_time) && isset($new_charge_time['take_effect_time']) && $new_charge_time['take_effect_time']){
            $take_effect_time=$new_charge_time['take_effect_time'];
            $nowtime=time();
            if ($nowtime>$take_effect_time) {
                // 设置了生效时间 并且 当前时间大于生效时间 返回true 其他返回false
                $is_new_effect_time= true;
            }
        }
        if(!$is_new_effect_time){
            $this->select_park_month_pay_1();
            exit();
        }
        $where_park['r.id']=$rule_id;
        $where_park['r.status']=1;
        $where_park['r.village_id'] = $village_id;
        $village_park_info=D('House_new_charge_rule')->join('AS r LEFT JOIN '.C('DB_PREFIX').'house_new_charge_prepaid AS p ON p.charge_rule_id = r.id')->where($where_park)->field('r.*,p.cycle,p.cycle_param,p.give_cycle_type,p.give_cycle_txt,p.give_cycle_datetype')->find();
        $bind_info=D('House_new_charge_standard_bind')->where(array('position_id'=>$parking_car['car_position_id'],'is_del'=>1,'rule_id'=>$rule_id))->field('*')->find();

        if (!empty($village_park_info['give_cycle_type'])||!empty($village_park_info['give_cycle_txt'])){
            $village_park_info['presented_park_month_num']=$village_park_info['give_cycle_type']?$village_park_info['give_cycle_type']:$village_park_info['give_cycle_txt'];
          }else{
            $village_park_info['presented_park_month_num']=0;
        }
        if ($bind_info['cycle']) {
            $village_park_info['park_month_num'] = $bind_info['cycle'];
        }else{
            $village_park_info['park_month_num'] = 1;
        }


        if($parking_car['end_time']>time()){//有值
            $parking_car['end_time']=strtotime(date('Y-m-d 23:59:59',$parking_car['end_time']));
            $end_time=$parking_car['end_time'];
        }else{
            //无值
            $end_time =  strtotime(date('Y-m-d 00:00:00'))-1;
        }
        $start_time=$end_time+1;
        if ($village_park_info['charge_valid_type']==1){
            $end_time=$village_park_info['park_month_num']*86400+$end_time;
        }elseif($village_park_info['charge_valid_type']==2){
            $end_time = strtotime("+".$village_park_info['park_month_num']." month", $end_time);

        }elseif($village_park_info['charge_valid_type']==3){
            $end_time = strtotime("+".$village_park_info['park_month_num']." year", $end_time);
        }

        if ($village_park_info['give_cycle_datetype']==1){
            $end_time= $village_park_info['presented_park_month_num']*86400+$end_time;
        }elseif($village_park_info['give_cycle_datetype']==2){
            $end_time = strtotime("+".$village_park_info['presented_park_month_num']." month", $end_time);

        }elseif($village_park_info['give_cycle_datetype']==3){
            $end_time = strtotime("+".$village_park_info['presented_park_month_num']." year", $end_time);
        }
       // $arr['end_time'] =date('Y-m-d', $end_time);
        $arr['end_time'] =date('Y-m-d',$start_time).'到'.date('Y-m-d', $end_time);
        if ($village_park_info['diy_type'] == 1) {
            $arr['diy_content'] = $village_park_info['diy_content']?$village_park_info['diy_content']:'';
        }
        $arr['totle_price'] = $village_park_info['unit_price']*$village_park_info['park_month_num'];
        $this->returnCode(0, $arr);
    }


    public function stored_pay_info()
    {
//        $this->_uid = 1358722;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $car_id = I('car_id', '');
        if (empty($car_id)) {
            $this->returnCodeError('车辆id不存在');
        }
        $arr = [];
        $where['car_id'] = $car_id;
        $where['village_id'] = $village_id;
        $parking_car = D('House_village_parking_car')->where($where)->find();
        if(empty($parking_car)){
            $arr['car_info'] = [];
        }
        $info['car_number'] = $parking_car['province'].$parking_car['car_number'];
        $parking_position = D('House_village_parking_position')->where(array('position_id'=>$parking_car['car_position_id']))->find();
        $info['position_num'] = $parking_position['position_num'];//车位
        $parking_garage = D('House_village_parking_garage')->where(array('garage_id'=>$parking_position['garage_id']))->find();
        $info['garage_num'] = $parking_garage['garage_num'];//车库
        $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        $info['village_name'] = $house_village['village_name'];
        $arr['info'] = $info;
        $park_config = M('house_village_park_config')->where(array('village_id'=>$village_id))->find();
        $arr['visitor_money'] = $park_config['visitor_money'];
        $this->returnCode(0, $arr);
    }



    public function custom_payment_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $bind_id = I('bind_id');
        if (empty($bind_id)) {
            $this->returnCode('20120051');
        }
        $payment_info = D('')->table(array(C('DB_PREFIX') . 'house_village_payment_standard_bind' => 'psb', C('DB_PREFIX') . 'house_village_payment_standard' => 'ps', C('DB_PREFIX') . 'house_village_payment' => 'p'))->where("psb.bind_id= '" . $bind_id . "' AND p.payment_id = psb.payment_id AND ps.standard_id = psb.standard_id")->find();
        unset($payment_info['pay_icon']);
        if ($payment_info['pay_type'] == 2) {
            $payment_info['price'] = round($payment_info['metering_mode_val'] * $payment_info['pay_money'], 2);
        } else {
            $payment_info['price'] = round($payment_info['pay_money'], 2);
        }

        if ($payment_info['position_id']) { //车位缴费
            $position_info = D('')->table(array(C('DB_PREFIX') . 'house_village_parking_position' => 'p', C('DB_PREFIX') . 'house_village_parking_garage' => 'g'))->where("p.position_id= '" . $payment_info['position_id'] . "' AND p.garage_id = g.garage_id")->find();
            if ($position_info['garage_num']) {
                $payment_info['payment_name'] = $payment_info['payment_name'] . '(' . $position_info['garage_num'] . '-' . $position_info['position_num'] . ')';
            }
        }
        if ($payment_info['pay_type'] == 1) {
            $payment_info['pay_type_desc'] = '固定模式';
        } else {
            $payment_info['pay_type_desc'] = '按金额*数量';
        }

        // 计算结束时间
        $cycle_type = array('Y' => 'year', 'M' => 'month', 'D' => 'day');
        $payment_info['end_time'] = date('Y-m-d', strtotime(date('Y-m-d', $payment_info['start_time']) . '+' . $payment_info['cycle_sum'] * $payment_info['pay_cycle'] . $cycle_type[$payment_info['cycle_type']]));
        $payment_info['start_time'] = date('Y-m-d', $payment_info['start_time']);
        $payment_info['max_sum'] = $payment_info['cycle_sum'] - $payment_info['paid_cycle'];
        $payment_info['min_sum'] = 1;
        if ($payment_info['position_id']) {
            $position = M('House_village_parking_position')->where(array('position_id' => $payment_info['position_id']))->find();
            if ($position) {
                $payment_info['position_area'] = $position['position_area'];
            } else {
                $payment_info['position_area'] = '';
            }
        } else {
            $payment_info['position_area'] = '';
        }

        $cycle_type = array(
            'Y' => '年',
            'M' => '月',
            'D' => '日',
        );
        $payment_info['cycle_type_desc'] = $cycle_type[$payment_info['cycle_type']];
        $arr = [];
        $arr['payment_info'] = $payment_info;
        $this->returnCode(0, $arr);

    }

    public function custom_payment_go_pay()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息

        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }

        $bind_id = I('bind_id');
        if (empty($bind_id)) {
            $this->returnCode('20120053');
        }
        $payment_info = D('')->table(array(C('DB_PREFIX') . 'house_village_payment_standard_bind' => 'psb', C('DB_PREFIX') . 'house_village_payment_standard' => 'ps', C('DB_PREFIX') . 'house_village_payment' => 'p'))->where("psb.bind_id= '" . $bind_id . "' AND p.payment_id = psb.payment_id AND ps.standard_id = psb.standard_id")->find();
        $max_sum = intval($payment_info['cycle_sum']) - intval($payment_info['paid_cycle']);

        $diy_cycle = I('diy_cycle');
        if (intval($diy_cycle) == 0) {
            $this->returnCode('20120052');
        }
        if ($diy_cycle > $max_sum) {
            $this->returnCode('20120052');
        }
        $pay_type = I('pay_type', 'custom_payment');

        $pay_name = I('pay_name');
        if (empty($pay_name)) {
            $this->returnCode('20120050');
        }
        if (empty(I('money'))) {
            $this->returnCode('20120048');
        }

        $data_order['money'] = I('money') + 0;

        $data_order['payment_bind_id'] = $bind_id;
        $data_order['payment_paid_cycle'] = $diy_cycle;

        $data_order['order_name'] = $pay_name;

        $data_order['uid'] = $this->_uid;
        $data_order['bind_id'] = $now_user_info['pigcms_id'];
        $data_order['village_id'] = $now_village['village_id'];
        $data_order['time'] = $_SERVER['REQUEST_TIME'];
        $data_order['paid'] = 0;
        $data_order['order_type'] = $pay_type;

        $userinfo = D('User')->get_user($this->_uid);

        $property_info = D('House_village_pay_order')->get_score($data_order, $userinfo);
        $data_order['score_can_use'] = $property_info['use_total_score_count'];
        $data_order['score_can_pay'] = $property_info['use_total_money'];
        $data_order['score_percent'] = $property_info['score_percent'];
        $data_order['score_can_get'] = $property_info['generate_integral'];

        $score_data['score'] = $property_info['use_total_score_count'];
        $score_data['desc'] = "缴纳" . $data_order['order_name'] . " " . I('money') . C('config.Currency_txt') . " 支出积分";
        $score_data['generate_integral'] = $property_info['generate_integral'];
        $score_data['generate_integral_desc'] = "缴纳" . $data_order['order_name'] . " " . I('money') . C('config.Currency_txt') . " 增加积分";

        if ($order_id = D('House_village_pay_order')->data($data_order)->add()) {
            $arr = [];
            // $arr['order_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=pay_order&order_id=' . $order_id . '&village_id=' . $village_id . '&score=' . $score_data['score'] . '&desc=' . $score_data['desc'] . '&generate_integral=' . $score_data['generate_integral'] . '&generate_integral_desc=' . $score_data['generate_integral_desc'];
            // $this->returnCode(0, $arr);
            //添加到订单，直接支付
            $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $pay_order_param = array(
                'business_type' => 'house_village_pay',
                'business_id' => $now_order['order_id'],
                'order_name' => $now_order['order_name'],
                'uid' => $now_order['uid'],
                'total_money' => $now_order['money'],
                'wx_cheap' => 0,
            );
            if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                $pay_order_param['is_own'] = 5;
            } else {
                $pay_order_param['is_own'] = 4;

            }

            $plat_order_result = D('Plat_order')->add_order($pay_order_param);
            if ($plat_order_result['error_code']) {
                $this->returnCodeError($plat_order_result['error_msg']);
            }
            $base_url = D('House_village')->base_url;
            $arr['type'] = 'plat';
            $arr['order_id'] = $plat_order_result['order_id'];
            $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
            $this->returnCode(0, $arr);
        } else {
            $this->returnCode('40000002');
        }
    }


    public function custom_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);
        $arr = [];

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);

        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);
        }
        $floor = M('House_village_floor')->where(array('floor_id' => $now_user_info['floor_id'], 'village_id' => $village_id))->find();
        $arr['floor_layer'] = $floor['floor_layer'];
        $arr['room_addrss'] = $now_user_info['room_addrss'];
        $arr['layer_num'] = $now_user_info['layer_num'];
        $arr['village_name'] = $now_village['village_name'];
        $this->returnCode(0, $arr);
    }

    public function custom_pay()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);

        $login_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息

        //家属 获取业主的欠费信息
        if ($login_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($login_user_info['parent_id'], $village_id, $this->_uid);
        } else {
            $now_user_info = $login_user_info;
        }

        $pay_type = I('pay_type', 'custom');

        $pay_name = I('pay_name');
        if (empty($pay_name)) {
            $this->returnCode('20120050');
        }
        if (empty(I('money'))) {
            $this->returnCode('20120048');
        }
        $data_order['money'] = I('money') + 0;

        $data_order['order_name'] = '社区缴费：' . $pay_name;

        // uid 和 bind_id 取业主
        $data_order['uid'] = $now_user_info['uid'];
        $data_order['bind_id'] = $now_user_info['pigcms_id'];
        // pay_uid 和 pay_bind_id 取当前支付人员信息
        $data_order['pay_uid'] = $this->_uid;
        $data_order['pay_bind_id'] = $login_user_info['pigcms_id'];

        $data_order['village_id'] = $now_village['village_id'];
        $data_order['time'] = $_SERVER['REQUEST_TIME'];
        $data_order['paid'] = 0;
        $data_order['order_type'] = $pay_type;

        $userinfo = D('User')->get_user($this->_uid);

        $property_info = D('House_village_pay_order')->get_score($data_order, $userinfo);
        $data_order['score_can_use'] = $property_info['use_total_score_count'];
        $data_order['score_can_pay'] = $property_info['use_total_money'];
        $data_order['score_percent'] = $property_info['score_percent'];
        $data_order['score_can_get'] = $property_info['generate_integral'];

        $score_data['score'] = $property_info['use_total_score_count'];
        $score_data['desc'] = "缴纳" . $data_order['order_name'] . " " . I('money') . C('config.Currency_txt') . " 支出积分";
        $score_data['generate_integral'] = $property_info['generate_integral'];
        $score_data['generate_integral_desc'] = "缴纳" . $data_order['order_name'] . " " . I('money') . C('config.Currency_txt') . " 增加积分";

        if ($order_id = D('House_village_pay_order')->data($data_order)->add()) {
            $arr = [];
            // $arr['order_url'] = $this->config['site_url'] . '/wap.php?g=Wap&c=House&a=pay_order&order_id=' . $order_id . '&village_id=' . $village_id . '&score=' . $score_data['score'] . '&desc=' . $score_data['desc'] . '&generate_integral=' . $score_data['generate_integral'] . '&generate_integral_desc=' . $score_data['generate_integral_desc'];
            // $this->returnCode(0, $arr);
            //添加到订单，直接支付
            $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $pay_order_param = array(
                'business_type' => 'house_village_pay',
                'business_id' => $now_order['order_id'],
                'order_name' => $now_order['order_name'],
                'uid' => $now_order['uid'],
                'total_money' => $now_order['money'],
                'wx_cheap' => 0,
            );
            if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                $pay_order_param['is_own'] = 5;
            } else {
                $pay_order_param['is_own'] = 4;

            }

            $plat_order_result = D('Plat_order')->add_order($pay_order_param);
            if ($plat_order_result['error_code']) {
                $this->returnCodeError($plat_order_result['error_msg']);
            }
            $base_url = D('House_village')->base_url;
            $arr['type'] = 'plat';
            $arr['order_id'] = $plat_order_result['order_id'];
            $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
            $this->returnCode(0, $arr);
        } else {
            $this->returnCode('40000002');
        }

    }

    //已缴费处理
    public function village_my_paylist()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息

        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }
        $arr = [];

        $pay_list_type[0] = array(
            'type' => 'all',
            'name' => '全部'
        );
        $pay_list_type[1] = array(
            'type' => 'property',
            'name' => '物业费'
        );
        $pay_list_type[2] = array(
            'type' => 'water',
            'name' => '水费'
        );
        $pay_list_type[3] = array(
            'type' => 'electric',
            'name' => '电费'
        );
        $pay_list_type[4] = array(
            'type' => 'gas',
            'name' => '燃气费'
        );
        $pay_list_type[5] = array(
            'type' => 'park',
            'name' => '停车费'
        );
        $pay_list_type[6] = array(
            'type' => 'custom',
            'name' => '其他缴费'
        );
        $pay_list_type[7] = array(
            'type' => 'custom_payment',
            'name' => '自定义缴费'
        );
        if ($pay_list_type) {
            // 查询下单元信息
            foreach ($pay_list_type as $k => $v) {
                $floor_id = $now_user_info['floor_id'];
                $d_house_village_floor = M('House_village_floor');
                $house_village_floor = $d_house_village_floor->where(array('floor_id' => $floor_id))->field('property_fee, water_fee, electric_fee, gas_fee, parking_fee')->find();
                if ($now_village['property_price'] <= 0 && $house_village_floor['property_fee'] <= 0) {
                    // 社区和单元均无物业价格去除物业类型
                    // unset($pay_list_type['property']);
                    unset($pay_list_type[1]);
                }
                if ($now_village['water_price'] <= 0 && $house_village_floor['water_fee'] <= 0) {
                    // 社区和单元均无水费价格去除水费类型
                    // unset($pay_list_type['water']);
                    unset($pay_list_type[2]);
                }
                if ($now_village['electric_price'] <= 0 && $house_village_floor['electric_fee'] <= 0) {
                    // 社区和单元均无电费价格去除电费类型
                    // unset($pay_list_type['electric']);
                    unset($pay_list_type[3]);
                }
                if ($now_village['gas_price'] <= 0 && $house_village_floor['gas_fee'] <= 0) {
                    // 社区和单元均无燃气价格去除燃气类型
                    //unset($pay_list_type['gas']);
                    unset($pay_list_type[4]);
                }
                if ($now_village['park_price'] <= 0 && $house_village_floor['parking_fee'] <= 0) {
                    // 社区和单元均无	停车位价格去除	停车位类型
                    //unset($pay_list_type['park']);
                    unset($pay_list_type[5]);
                }
                if ($now_village['has_property_pay'] == 0) {
                    // 禁止自定义缴费  去除自定义缴费
                    //unset($pay_list_type['custom_payment']);
                    unset($pay_list_type[6]);
                }
                if ($now_village['has_custom_pay'] == 0) {
                    // 禁止临时缴费  去除临时缴费
                    //unset($pay_list_type['custom']);
                    unset($pay_list_type[7]);
                }
            }

        }

        $pay_list_type = array_values($pay_list_type);
        $arr['pay_type_list'] = $pay_list_type;

        $arr['has_custom_pay'] = $now_village['has_custom_pay'];
        $this->returnCode(0, $arr);
    }

    public function village_my_pay_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $order_type = I('order_type', 'all');
        $aPage = I('page', 1);
        $now_village = $this->get_village($village_id);

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息

        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }

        //显示自己所缴费用 业主显示房屋所有缴

        if($_GET['village_type'] == 'new'){
            $field = 'o.*,`p`.`start_time`,`p`.`end_time`,`r`.`e_record_id`';
            $join = 'left join ' . C('DB_PREFIX') . 'house_village_detail_record as `r` on o.order_id=r.order_id';
            $order = 'o.order_id desc';
            $where = '`o`.`is_paid`=1 AND (`o`.`pay_bind_id`=' . $now_user_info['pigcms_id'] . ') AND `o`.`village_id`=' . $now_village['village_id'];
            $order_list = D('House_new_pay_order')->alias('`o`')->field($field)->join($join)->where($where)->page($aPage, 20)->order($order)->select();
        }else{
            $field = 'o.*,`r`.`e_record_id`';
            $join = 'left join ' . C('DB_PREFIX') . 'house_village_property_paylist as `p` on o.order_id=p.order_id';
            $join1 = 'left join ' . C('DB_PREFIX') . 'house_village_detail_record as `r` on o.order_id=r.order_id';
            $order = 'o.order_id desc';
            $where = '`o`.`paid`=1 AND (`o`.`bind_id`=' . $now_user_info['pigcms_id'] . ') AND `o`.`village_id`=' . $now_village['village_id'];

            if ($order_type != 'all') {
                $where .= ' AND `o`.`order_type`="' . $order_type . '"';
            }
            $where .= ' AND `o`.`order_type` != "all"';
            $order_list = D('House_village_pay_order')->alias('`o`')->field($field)->join($join)->join($join1)->where($where)->page($aPage, 20)->order($order)->select();
        }
        $is_open_e = $this->is_open_e($village_id,'is_open,is_tui');
        $dataList = [];
        foreach ($order_list as $Key => $value) {
            if(empty($is_open_e))
                $list['is_show'] = 2;
            elseif($is_open_e['is_open'] == 1 && empty($value['e_record_id']) && $is_open_e['is_tui'] == 2)
                $list['is_show'] = 1;
            else
                $list['is_show'] = 2;
            $list['order_id'] = $value['order_id'];
            $list['order_name'] = $value['order_name'];
            $list['order_type'] = $value['order_type'];
            $list['money'] = $value['money'];
            $list['time'] = date('Y-m-d H:i', $value['pay_time']);
            if($_GET['village_type'] == 'new'){
                if($value['is_refund'] == 2)
                    $list['order_name'] .= '（已退款）';
            }else{
                if($value['order_status'] == 2)
                    $list['order_name'] .= '（已退款）';
            }
            $dataList[] = $list;
        }
        //判断小区是否开启电子发票功能
        //$is_open_e = $this->is_open_e($village_id,'is_open,is_tui');
        if(empty($is_open_e['is_tui']) || $is_open_e['is_tui'] == 1)
            $is_open = 2;
        else
            $is_open = $is_open_e['is_open'];
        $arr = [];
        $arr['order_list'] = $dataList;
        $arr['is_show'] = $is_open;
        $this->returnCode(0, $arr);
    }

    public function village_my_pay_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $order_id = I('order_id', '');
        if (empty($order_id)) {
            $this->returnCode('20130006');
        }
        $now_village = $this->get_village($village_id);

        $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息

        //家属 获取业主的欠费信息
        if ($now_user_info['parent_id']) {
            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
        }
        if($now_user_info['vacancy_id']){
            $date_month = M('House_village_property_standard_bind')
                ->join('AS sb LEFT JOIN '.C('DB_PREFIX').'house_village_property_standard AS s ON s.id = sb.standard_id')
                ->where(['sb.pigcms_id'=>$now_user_info['vacancy_id'],'is_del'=>1])
                ->getField('s.date_month');
            if(!empty($date_month)){
                $date_month = unserialize($date_month);
                $property_fee = array();
                foreach ($date_month as $k1=>$v1){
                    $property_fee[] = $v1['price'].'元/平方米/月--'.$v1['date_month'];
                }
            }else{
                $property_fee = array();
            }
        }else{
            $property_fee = array();
        }
        //显示自己所缴费用 业主显示房屋所有缴
        $arr = [];
        $field = 'o.*,`p`.`start_time`,`p`.`end_time`';
        $join = 'left join ' . C('DB_PREFIX') . 'house_village_property_paylist as `p` on o.order_id=p.order_id';
        $order = 'o.order_id desc';
        $where = '`o`.`paid`=1 AND (`o`.`uid` = ' . $now_user_info['uid'] . ' OR `o`.`bind_id`=' . $now_user_info['pigcms_id'] . ') AND `o`.`village_id`=' . $now_village['village_id'];
        $order_info = D('House_village_pay_order')->alias('`o`')->field($field)->join($join)->where($where)->where(array('o.order_id' => $order_id))->order($order)->find();

        if ($order_info) {
            if($order_info['cashier_id']){
                $cashier_info = D('House_village_pay_cashier_order')->get_one($order_info['cashier_id']);
                $cashier_order_list = M('House_village_pay_order')->where(['cashier_id'=>$order_info['cashier_id']])->select();
                $order_all_money = 0;
                foreach ($cashier_order_list as $v){
                    $order_all_money += $v['money'];
                }
                $order_info['money'] = sprintf("%.2f",($order_info['money']/$order_all_money)* $cashier_info['money']);
            }
            // 业主信息
            $arr['money_num'] = '-' . $order_info['money'] . C('config.Currency_txt');
            if ($order_info['order_type'] != 'custom_payment') {
                $arr['image'] = $this->config['site_url'] . "/static/images/house/" . $order_info['order_type'] . ".png";
            } else {
                $standard_bind = M('house_village_payment_standard_bind')->where(array('bind_id' => $order_info['payment_bind_id']))->find();
                $standard = M('House_village_payment_standard')->where(array('standard_id' => $standard_bind['standard_id']))->find();
                $arr['image'] = file_domain() . $standard['pay_icon'];
            }
            $user_info = D('House_village_user_bind')->where(array('pigcms_id' => $order_info['bind_id']))->find();
            if($user_info['single_id'] && $user_info['floor_id'] && $user_info['vacancy_id'] && $user_info['layer_num'] && $user_info['village_id']){
                $user_info['address'] = D('House_village')->get_single_floor_room($user_info['single_id'],$user_info['floor_id'],$user_info['layer_num'],$user_info['vacancy_id'],$user_info['village_id']);
            }

            $menus_list = [];
            if ($order_info['order_name']) {
                $menus_list[] = array(
                    'name' => '缴费项目',
                    'value' => $order_info['order_name'],
                );
            }
            if ($order_info['time']) {
                $menus_list[] = array(
                    'name' => '缴费时间',
                    'value' => date('Y-m-d H:i', $order_info['pay_time']),
                );
            }
            if($order_info['pay_cost_type'] != ''){
                if($order_info['pay_cost_type'] == 1)
                {
                    $pay_cost_type = '积分抵扣';
                }else{
                    $pay_cost_type = '业主缴费';
                }
                $menus_list[] = array(
                    'name' => '缴费类型',
                    'value' => $pay_cost_type,
                );
            }
            if ($user_info['address']) {
                $menus_list[] = array(
                    'name' => '缴费房间',
                    'value' => D('House_village')->get_single_floor_room($user_info['single_id'],$user_info['floor_id'],$user_info['layer_id'],$user_info['vacancy_id'],$user_info['village_id']),
                );
            }
            if ($order_info['money']) {
                $menus_list[] = array(
                    'name' => '账单金额',
                    'value' => $order_info['money'] . C('config.Currency_txt'),
                );
            }
            if($order_info['pay_cost_type'] == 1)
            {
                $menus_list[] = array(
                    'name' => '积分抵扣数量',
                    'value' => $order_info['score_can_pay'],
                );
            }
            if($order_info['order_type'] == 'property'){
                if ($order_info['house_size']) {
                    $menus_list[] = array(
                        'name' => '房屋面积',
                        'value' => $order_info['house_size'] . '平方米',
                    );
                }
                if ($order_info['property_fee']) {
                    $menus_list[] = array(
                        'name' => '物业单价',
                        'type'=>1,
                        'value' => $property_fee,
                    );
                }
            }
            //优化 start
            if(in_array($order_info['order_type'],['water','electric','gas']))
            {
                $return_data = $this->meterReading($user_info['vacancy_id'],$village_id,$pigcms_id,$order_info['order_type']);
                $menus_list[] = array(
                    'name' => '用量',
                    'value' => $return_data['dosage'],
                );
                $menus_list[] = array(
                    'name' => '公摊',
                    'value' => $return_data['pool_ammeter'],
                );
                $menus_list[] = array(
                    'name' => '倍率',
                    'value' => $return_data['rate'],
                );
            }
            //优化 end

            $list = $menus_list;

        } else {
            $list = [];
        }
        $is_open_e = $this->is_open_e($village_id,'is_open,is_tui');
        $is_record = $this->is_record($order_id);
        if(empty($is_open_e))
            $arr['is_show'] = 2;
        elseif($is_open_e['is_open'] == 1 && $is_record == 1 && $is_open_e['is_tui'] == 2)
            $arr['is_show'] = 1;
        else
            $arr['is_show'] = 2;
        $arr['order'] = $list;
        $this->returnCode(0, $arr);
    }

    /**
     * 判断相应的订单id是否已开电子发票
     * @author lijie
     * @date_time 2020/07/06
     * @param $order_id
     * @return mixed
     */
    public function is_record($order_id)
    {
        $e_record = D('House_village_detail_record');
        $where['order_id'] = $order_id;
        $is_record = $e_record->is_record($where);
        return $is_record;
    }

    //详情
    public function village_activity()
    {
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $now_village = $this->get_village($village_id);
        if ($now_village['has_activity']) {
            $database_house_village_activity = D('House_village_activity');
            $where['id'] = I('activity_id') + 0;
            $where['status'] = 1;
            $now_activity = $database_house_village_activity->house_village_activity_detail($where);
            if ($now_activity['status'] == 0) {
                $this->returnCode('20120045');
            }
            $activity_detail = $now_activity['detail'];
            // 查询是否已报名
            $condition = array();
            $condition['user_bind_id'] = $this->_uid;
            $condition['activity_id'] = I('activity_id') + 0;
            $exist_activity = D('House_village_activity_apply')->where($condition)->count();
            foreach ($activity_detail['pic'] as &$v) {
                $v = file_domain() . '/upload/activity/' . $v;
            }
            $arr = [];
            $arr['pic'] = $activity_detail['pic'];
            $arr['title'] = $activity_detail['title'];
            if(getFormatNumber($activity_detail['apply_fee'])){
                $arr['apply_fee'] = $activity_detail['apply_fee'] . C('config.Currency_txt');
            }else{
                $arr['apply_fee'] = '免费';
            }
            $arr['activity_start_time'] = date('Y-m-d', $activity_detail['activity_start_time']);
            $arr['activity_end_time'] = date('Y-m-d', $activity_detail['activity_end_time']);
            $arr['apply_end_time'] = date('Y-m-d', $activity_detail['apply_end_time']);
            if ($activity_detail['now_activity_apply_sum'] > 0) {
                $arr['now_activity_apply_sum'] = $activity_detail['now_activity_apply_sum'];
            } else {
                $arr['now_activity_apply_sum'] = 0;
            }
            $arr['activity_apply_remain_sum'] = $activity_detail['remain_num'];
            $arr['apply_limit_num'] = $activity_detail['apply_limit_num'];
            $arr['content'] = replace_file_domain_content_img($activity_detail['content']);

            if (time() <= ($activity_detail["apply_end_time"] + 86400)) {
                if ($exist_activity > 0 && $activity_detail["is_repeat_join"] == 0) {
                    $arr['status'] = 1;
                    $arr['statusDesc'] = '已报名';
                } else {
                    $arr['status'] = 2;
                    $arr['statusDesc'] = '我要报名';
                }
            } else {
                $arr['status'] = 3;
                $arr['statusDesc'] = '报名已截止';
            }
            $this->returnCode(0, $arr);
        } else {
            $this->returnCode('20120044');
        }
    }

    //报名
    public function village_activity_apply()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $activity_id = I('activity_id');
        if (!$activity_id) {
            $this->returnCode('20090171');
        }

        $database_house_village_activity = D('House_village_activity');
        $where['id'] = $activity_id;
        $now_activity = $database_house_village_activity->house_village_activity_detail($where);
        $now_activity = $now_activity['detail'];
        if (!$now_activity) {
            $this->returnCode('20120045');
        }
        if (time() > $now_activity['apply_end_time'] + 86400) {
            $this->returnCode('20120046');
        }

        if ($now_activity['is_full']) {
            $this->returnCode('20120047');
        }

        $database_house_village_activity_apply = D('House_village_activity_apply');

        //判断是否可以重复报名
        if ($now_activity['is_repeat_join'] == 0) { // 不可重复报名
            $where = array();
            $where['phone'] = I('phone');
            $where['activity_id'] = $activity_id;
            $exist_activity = $database_house_village_activity_apply->where($where)->count();
            if ($exist_activity) {
                $this->returnCodeError('您当前不可以重复报名');
            }
        }
        $data['name'] = I('name');
        if (empty($data['name'])) {
            $this->returnCode('20046018');
        }
        $data['phone'] = I('phone');
        if (empty($data['phone'])) {
            $this->returnCode('20046019');
        }
        if (!C('config.international_phone') && !preg_match('/^[0-9]{11}$/', $data['phone'])) {
            $this->returnCodeError('请填写正确的手机号');
        }
        $data['apply_num'] = I('apply_num');
        if (empty($data['apply_num'])) {
            $this->returnCodeError('请填写报名人数');
        }
        $data['village_id'] = $village_id;
        $data['activity_id'] = $activity_id;
        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_activity = D('House_village_activity');

        $where['phone'] = $data['phone'];
        $where['type'] = ['in', [0,1,2,3]];
        $where['status'] = 1;
        $where['village_id'] = $data['village_id'];
        $bind_info = $database_house_village_user_bind->where($where)->find();
        if ($bind_info) {
            $data['user_bind_id'] = $bind_info['uid'];
        } else {
            $where_user = [
                'phone' => $data['phone'],
                'status' =>1
            ];
            $uid = M('User')->where($where_user)->getField('uid');
            if ($uid) {
                $data['user_bind_id'] = $uid;
            } else {
                $data['user_bind_id'] = $this->_uid;
            }
        }

        $Map['id'] = $data['activity_id'];
        $now_activity = $database_house_village_activity->house_village_activity_detail($Map);
        $now_activity = $now_activity['detail'];

        $apply_where['activity_id'] = $data['activity_id'];
        $apply_where['is_del'] = 0;
        $apply_where['apply_status'] = 1;
        $now_apply_sum = D('House_village_activity_apply')->where($apply_where)->sum('apply_num');
        if ($now_activity['apply_now_num']) {
            if ($data['apply_num'] > ($now_activity['apply_now_num'] - $now_apply_sum)) {
                $this->returnCodeError('超出单次报名人数限制');
            }
        } else if ($now_activity['apply_limit_num']) {
            if ($data['apply_num'] > ($now_activity['apply_limit_num'] - $now_apply_sum)) {
                $this->returnCodeError('当前报名人数已满');
            }
        }

        $data['apply_time'] = time();
        $data['village_id'] = $village_id;
        $data['apply_status'] = 1;
        $data['memo'] = I('memo');
        $insert_id = M('House_village_activity_apply')->data($data)->add();
        if ($insert_id) {
            $this->returnCodeOk(L_('报名成功'));
        } else {
            $this->returnCodeOk(L_('报名失败，请重试'));
        }
    }

    //快递代收
    public function express_service_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $database_house_village_express = D('House_village_express');

        $has_express_service = $this->getHasConfig($village_id, 'has_express_service');
        if ($has_express_service) {
            $where['village_id'] = $village_id;
            $where['uid'] = $this->_uid;
            $list = $database_house_village_express->express_service_list($where);

            $arr1 = array('未取件', '已取件（业主)', '已取件（小区）');
            $paidDesc = array('未支付', '已支付');
            $dataList = [];
            $express_config = M('House_village_express_config')->where(array('village_id' => $village_id))->find();
            foreach ($list['list'] as $k => $v) {
                $model['id'] = $v['id'];
                $model['express_no'] = $v['express_no'];
                $model['status'] = $v['status'];
                $model['statusDesc'] = $arr1[$v['status']];
                $model['fetch_code'] = $v['fetch_code'];
                $model['express_name'] = $v['express_name'];
                $model['send_time'] = date('Y-m-d H:i:s', $v['order_info']['send_time']);
                $model['money'] = $v['money'] . C('config.Currency_txt');
                $model['price'] = $v['money'];
                $model['paid'] = $v['order_info']['paid'];
                $model['paidDesc'] = $paidDesc[$v['order_info']['paid']];
                $model['memo'] = $v['memo'];
                $model['add_time'] = date('Y-m-d H:i:s', $v['add_time']);
                $model['delivery_time'] = date('Y-m-d H:i:s', $v['delivery_time']);
                if (empty($v["order_info"]["paid"]) && $express_config["status"] == 1 && $v["status"] == 0) {
                    $model['expressDesc'] = '预约上门送件';
                    $model['expressStatus'] = 1;
                    $model['chk_express'] = '确认取件';
                    $model['chk_status'] = 1;

                } elseif (!empty($v["order_info"]) && ($v["order_info"]["paid"] == 1) && ($v["order_info"]["status"] == 0)) {
                    $model['expressDesc'] = '派送中';
                    $model['expressStatus'] = 2;
                    $model['chk_express'] = '确认取件';
                    $model['chk_status'] = 1;
                } else {
                    $model['expressDesc'] = '';
                    $model['expressStatus'] = 3;
                    $model['chk_express'] = '';
                    $model['chk_status'] = 3;
                }
                $dataList[] = $model;
            }

            $arr['list'] = $dataList;

            $this->returnCode(0, $arr);
        } else {
            $this->returnCode('20120019');
        }

    }

    public function express_type_time()
    {
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $express_config = M('House_village_express_config')->where(array('village_id' => $village_id))->find();
        $arr = [];
        $arr['start_time'] = date('H:i',$express_config['start_time']);
        $arr['end_time'] = date('H:i',$express_config['end_time']);
        $this->returnCode(0, $arr);
    }

    //预约取件
    public function express_appoint_add()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $express_id = I('express_id');
        if(empty($express_id)){
            $this->returnCode('20090050');
        }
        $send_time = I('send_time');//送达时间
        if(empty($send_time)){
            $this->returnCode('20090212');
        }
        //业务处理
        $now_user = D('User')->get_user($this->_uid);
        if (empty($now_user)) {
            $this->returnCode('20045011');
        }
        $database_house_village_express_order = D('House_village_express_order');

        $order_where['express_id'] = $express_id;
        //$order_where['paid'] = 0;

        $now_order = $database_house_village_express_order->house_village_express_order_detail($order_where);
        $now_order = $now_order['detail'];
        $express_config = M('House_village_express_config')->where(array('village_id' => $village_id))->find();
        $time = strtotime($send_time);
        $start_time = strtotime(date('G:i:s', $express_config['start_time']));
        $end_time = strtotime(date('G:i:s', $express_config['end_time']));

        // 配送时间段
        $e_time = strtotime(date('G:i:s', strtotime($send_time)));

        if (empty($send_time)) {
            $this->returnCode('20090212');
        }

        if ($time < time()) {
            $this->returnCodeError('预约时间超出代送范围，请重新选择');
        }
        if ($e_time<$start_time || $e_time>$end_time) {
            $this->returnCode('预约时间超出代送范围，请重新选择');
        }

        $base_url = D('House_village')->base_url;
        if ($now_order) {
            $saveArr=array('send_time'=>$time);
            $database_house_village_express_order->where(array('order_id'=>$now_order['order_id'],'express_id'=>$express_id))->data($saveArr)->save();

            if ($now_order['paid'] == 0) {
                $now_user = D('User')->get_user($this->_uid);
                if (empty($now_user)) {
                    $this->returnCode('20045011');
                }

                $use_money = $now_order['express_collection_price'];

                $pay_order_param = array(
                    'business_type' => 'house_village_express',
                    'business_id' => $now_order['order_id'],
                    'order_name' => '快递代送',
                    'uid' => $now_user['uid'],
                    'total_money' => $use_money,
                    'wx_cheap' => 0,
                );

                $plat_order_result = D('Plat_order')->add_order($pay_order_param);
                $arr = [];
                $arr['type'] = 'plat';
                $arr['order_id'] = $plat_order_result['order_id'];
                $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
                $this->returnCode(0, $arr);
            }else{
                $arr = [];
                $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/village/my/expressManagement?current=1&village_id='.$village_id.'&pigcms_id='.$pigcms_id;
                $this->returnCode(0, $arr);
            }

        }else{
            $now_user = D('User')->get_user($this->_uid);
            $data['express_id'] = $express_id;

            $data['send_time'] = strtotime($send_time);
            $data['uid'] = $this->_uid;
            $data['phone'] = $now_user['phone'];
            $data['express_collection_price'] = I('express_collection_price') + 0;
            $data['village_id'] =$village_id;
            $data['add_time'] = time();

            $express_order_id = $database_house_village_express_order->data($data)->add();
            if (!$express_order_id) {
                $this->returnCode('20120040');
            } else {
                $now_user = D('User')->get_user($this->_uid);
                if (empty($now_user)) {
                    $this->returnCode('40000051');
                }
                $order_where['express_id'] = $express_order_id + 0;
                $order_where['paid'] = 0;
                $now_order = $database_house_village_express_order->house_village_express_order_detail($order_where);
                $now_order = $now_order['detail'];
                $use_money = $now_order['express_collection_price'];

                $pay_order_param = array(
                    'business_type' => 'house_village_express',
                    'business_id' => $now_order['order_id'] ? $now_order['order_id'] : $express_order_id,
                    'order_name' => '快递代送',
                    'uid' => $now_user['uid'],
                    'total_money' => $use_money ? $use_money : $data['express_collection_price'],
                    'wx_cheap' => 0,
                );

                $plat_order_result = D('Plat_order')->add_order($pay_order_param);
                $arr = [];
                $arr['type'] = 'plat';
                $arr['order_id'] = $plat_order_result['order_id'];
                $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat';
                $this->returnCode(0, $arr);

            }
        }

    }



    //确认取件
    public function express_edit()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $database_house_village_express = D('House_village_express');
        $id = I('id') + 0;
        $status = 1;
        if (!$id || !$status) {
            $this->error('传递参数有误！');
        }

        $where['id'] = $order_where['express_id'] = $id;
        $data['status'] = $status;

        $database_house_village_express_order = D('House_village_express_order');
        $database_house_village_express_order->house_village_express_order_edit($order_where, $data);
        $data['delivery_time'] = time();
        $result = $database_house_village_express->house_village_express_edit($where, $data);
        if (!$result) {
            $this->returnCode('20120040');
        } else {
            if ($status == 1) {
                $express_config = M('House_village_express_config')->where(array('village_id' => $village_id))->find();
                $order_info = M('House_village_express')->field('e.id,o.send_time,u.name,ex.name as express_name , e.express_no,v.village_name')->join('as e LEFT JOIN ' . C('DB_PREFIX') . 'house_village_express_order  o ON e.id = o.express_id left join ' . C('DB_PREFIX') . 'express ex ON e.express_type = ex.id left join ' . C('DB_PREFIX') . 'house_village v ON e.village_id = v.village_id left join  ' . C('DB_PREFIX') . 'house_village_user_bind u ON e.uid = u.uid')->where(array('e.village_id' => $village_id, 'e.id' => $id))->find();
                if ($this->config['village_sms'] && $order_info['send_time'] > 0) {
                    $sms_data = array('mer_id' => $express_config['village_id'], 'store_id' => 0, 'type' => 'village_express');
                    $sms_data['uid'] = 0;
                    $sms_data['mobile'] = $express_config['notice_phone'];
                    $sms_data['sendto'] = 'village';
                    $sms_data['content'] = '【提醒】您好，' . $order_info['village_name'] . $order_info['name'] . '业主，已确认收货，收货时间:' . date('Y-m-d H:i', $order_info['send_time']) . '，' . $order_info['express_name'] . '，单号：' . $order_info['express_no'] . '。[' . $this->config['site_name'] . ']';
                    Sms::sendSms($sms_data);
                }
            }
            $this->returnCodeOk(L_('取件成功'));
        }
    }

    //全部取件
    public function confirm_receipt_all()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $House_village_user_bindModel = D('House_village_user_bind');
        $bind_village_info = $House_village_user_bindModel->field(true)->where(array('village_id' => $village_id, 'pigcms_id' => $pigcms_id, 'uid' => $this->_uid))->find();
        $database_house_village_express = D('House_village_express');
        $res = $database_house_village_express->where(array('village_id' => $village_id, 'phone' => $bind_village_info['phone']))->data(array('status' => 1, 'delivery_time' => time(), 'take_uid' => $this->_uid, 'take_nickname' => $bind_village_info['name']))->save();
        if ($res) {
            $this->returnCodeOk(L_('取件成功!'));
        } else {
            $this->returnCodeOk(L_('取件失败!'));
        }
    }

    //待发列表
    public function express_send_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $page = I('page', '1');
        $listRows = I('listRows', '10');
        $has_express_send = $this->getHasConfig($village_id, 'has_express_send');
        if ($has_express_send) {
            $where['village_id'] = $village_id;
            $where['uid'] = $this->_uid;

            $send_list = M('House_village_express_send')->where($where)->order('send_id desc')->page($page, $listRows)->select();
            $this->assign('send_list', $send_list);
            $dataList = [];
            foreach ($send_list as $k => $v) {
                $express_info = M('Express')->where(array('status' => 1, 'code' => $v['express']))->find();
                $list['express'] = $v['express'];
                $list['expressDesc'] = $express_info['name'];
                $list['add_time'] = date('Y-m-d H:i:s', $v['add_time']);
                $list['weightDesc'] = $v['weight'] . '(kg)';
                $list['send_price'] = $v['send_price'] . C('config.Currency_txt');
                $list['send_uname'] = $v['send_uname'];
                $list['send_phone'] = $v['send_phone'];
                $list['send_adress'] = $v['send_city'] . $v['send_adress'];
                $list['collect_uname'] = $v['collect_uname'];
                $list['collect_phone'] = $v['collect_phone'];
                $list['collect_adress'] = $v['collect_city'] . $v['collect_adress'];
                $list['remarks'] = $v['remarks'];
                $dataList[] = $list;
            }
            $arr = [];
            $arr['send_list'] = $dataList;

            $this->returnCode(0, $arr);
        } else {
            $this->returnCode('20120019');
        }

    }

    //快递信息//文件类型
    public function express_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        //2020/8/24 start
        $is_open_pay_management = D('House_menu_new')->getPayCostAppIsUsable($village_id);
//        if(!$count){
//            $this->returnCode('20200003');//由于您购买的套餐中不包括收费管理功能，所以导致该功能无法使用
//        }
        //2020/8/24 end
        $express_tmp = M('Express')->where(array('status' => 1))->select();
        $arr = [];
        $dataList = [];
        if ($express_tmp) {
            foreach ($express_tmp as $key => $value) {
                $dataList[] = array(
                    'name' => $value['code'],
                    'value' => $value['name']
                );

            }
        }
        $arr['express_list'] = $dataList;
        $arr['goods_type'] = array('文件', '数码产品', '生活用品', '服饰', '食品', '其他');
        $express_send_price = $this->getHasConfig($village_id, 'express_send_price');
//        $arr['express_send_price'] = $express_send_price;
        //2020/8/24 start
        $arr['express_send_price'] = $is_open_pay_management?$express_send_price:0;
        //2020/8/24 end
        $this->returnCode(0, $arr);

    }

    public function express_send_add()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        //业务处理
        if (I('send_price')) {
            $userInfo = D('User')->where(array('uid' => $this->_uid))->field('now_money')->find();
            if ($userInfo['now_money'] < I('send_price')) {
                $this->returnCode('50000005');
            }
        }
        if (empty(I('send_uname')) || empty(I('collect_uname'))) {
            $this->returnCode('20090059');
        }

        if (empty(I('collect_phone')) || empty(I('send_phone'))) {
            $this->returnCode('20090060');
        }
        if (empty(I('collect_city')) || empty(I('send_city')) || empty(I('send_adress')) || empty(I('send_adress'))) {
            $this->returnCode('10052002');
        }



        $data['send_uname'] = I('send_uname');
        $data['send_phone'] = I('send_phone');
        $data['send_city'] = I('send_city');
        $data['send_adress'] = I('send_adress');
        $data['collect_uname'] = I('collect_uname');
        $data['collect_phone'] = I('collect_phone');
        $data['collect_city'] = I('collect_city');
        $data['collect_adress'] = I('collect_adress');
        $data['weight'] = I('weight', '1');
        $data['goods_type'] = I('goods_type');
        $data['express'] = I('express');
        $data['remarks'] = I('remarks');
        $data['send_price'] = I('send_price', 0);
        $data['village_id'] = $village_id;


        $data['uid'] = $this->_uid;
        $data['add_time'] = time();

        $res = D("House_village_express_send")->data($data)->add();
        if ($res) {
            //2020/8/24 新增 start  //由于您购买的套餐中不包括收费管理功能，所以导致该功能无法使用
            $express_send_price = $this->getHasConfig($village_id, 'express_send_price');
            $is_open_pay_management = D('House_menu_new')->getPayCostAppIsUsable($village_id);
            //2020/8/24 新增 end
            if($is_open_pay_management) {
                //以下两行代码以前就存在 判断新加的 注：2020/8/24
                D('User')->where(array('uid' => $this->_uid))->setDec('now_money', I('send_price', 0));
                D('User_money_list')->add_row($this->_uid, 2, I('send_price', 0), "支付待寄快递服务费 " . I('send_price', 0) . C('config.Currency_txt') . "", true, 5, $res);
            }
            $order_param['village_id'] = $village_id;
            $order_param['desc'] = '快递代发费用';
            $order_param['balance_pay'] = I('send_price', 0);
            $order_param['payment_money'] = 0;
            $order_param['is_own'] = 4;
            $order_param['order_type'] = 'express';
            $order_param['order_id'] = 0;

            if($is_open_pay_management>0) {
                //以下一行代码以前就存在 判断新加的 注：2020/8/24
                $return = D('SystemBill')->bill_method(4, $order_param);
            }
            $this->returnCodeOk(L_('添加成功!'));
        }


    }

    public function get_visitor_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $arr = [];
        $bind_info = $this->check_village_session($village_id, $pigcms_id);
        if (!in_array($bind_info['type'],[0,3])) {
            $this->returnCodeError('您当前不是业主身份无法使用该功能');
        }
        $arr['owner_name'] = $bind_info['name'];
        $arr['owner_phone'] = $bind_info['phone'];
        $arr['address'] = D('House_village')->get_single_floor_room($bind_info['single_id'],$bind_info['floor_id'],$bind_info['layer_id'],$bind_info['vacancy_id'],$bind_info['village_id']);;

        $now_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        if($now_village['is_visitor_car'] == 1){
            $is_park_rate = false;//预存停车费的  //2020/4/20新加功能,暂时不处理,由于前端没做功能
//            $house_village_park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
//            $visitor_money = $house_village_park_config['visitor_money'];
        }else{
            $is_park_rate = false;//预存停车费的
            //$visitor_money = 0;
        }
        //开门权限
        $is_open_door = D('House_village')->village_door_status($village_id);

        //分享二维码 2020/12/7 start
        $base_url = D('House_village')->base_url;
        $share_url = $this->config['site_url'] . $base_url . 'pages/village/visitorPass/visitorinfo?village_id='.I('village_id').'&pigcms_id='.I('pigcms_id');
        $share_qrcode = $this->config['site_url'].U('get_own_qrcode',array('qrCon'=>urlencode(htmlspecialchars_decode($share_url))));
        $arr['share_qrcode'] = $share_qrcode;
        $arr['share_url'] = $share_url;
        //分享二维码 end

        $arr['is_park_rate'] = $is_park_rate;
        $arr['is_open_door'] = $is_open_door;
        $arr['is_face'] = $this->config['is_face'];
//        $arr['visitor_money'] = $visitor_money;
        $this->returnCode(0, $arr);
    }
    //分享页获取业主信息 访客自主填写信息
    public function getShareOwnerInfo(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id', '');
        $uid = $this->_uid;
        //查询访客是否添加来访信息(未通行)
        $map['uid'] =$uid;
        $map['village_id'] =$village_id;
//        $map['status'] = 0;
        $bind_where['add_time'] = ['egt',strtotime(date('Y-m-d',time()))];
        $visitor = D('House_village_visitor')->where($map)->find();
        if($visitor){
            $share_arr['visitor_status'] = true;//已添加，存在未通行
        }else{
            $share_arr['visitor_status'] = false;//不存在未通行信息
        }


        $pigcms_id = I('pigcms_id');
        $is_open_door = I('is_open_door');//是否允许开门
        if(!$pigcms_id){
            $this->returnCodeError('参数异常');
        }

        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $bind_where['uid'] = $uid;
        $bind_where['village_id'] = $village_id;
//        $bind_where['owner_uid'] = $pigcms_id;
        $bind_where['add_time'] = ['egt',strtotime(date('Y-m-d',time()))];
        $bind_visitor = D('House_village_visitor')->where($bind_where)->find();
        if($bind_visitor){
            $share_arr['visitor_id'] = $bind_visitor['id'];
            $share_arr['is_join'] = true;
        }else{
            $share_arr['is_join'] = false;
        }
        $ownerInfo = D('House_village_user_bind')
            ->where(['pigcms_id'=>$pigcms_id])
            ->field('pigcms_id,name,phone,village_id,floor_id,vacancy_id,single_id,layer_id')
            ->find();
        $owner_names = mb_substr($ownerInfo['name'], 0, 1, 'utf-8');
//        $share_arr['owner_name'] =substr_replace($ownerInfo['name'],'**',1);
        $share_arr['owner_name'] =$owner_names.'**';
        if(strlen($ownerInfo['phone']) == 11){
            $share_arr['owner_phone'] =substr_replace($ownerInfo['phone'],'****',3,4);
        }else{
            $share_arr['owner_phone'] = '****';
        }
        $share_arr['address'] = D('House_village')->get_single_floor_room($ownerInfo['single_id'],$ownerInfo['floor_id'],$ownerInfo['layer_id'],$ownerInfo['vacancy_id'],$ownerInfo['village_id']);;
        $share_arr['visitor_uid'] = $this->_uid;//访客uid
        //允许开门
        if($is_open_door) {
            //访客开门方式
            $open_door_type = D('House_village_about_config')->where(['village_id' => $village_id])->getField('open_door_type');
            $share_arr['open_door_type'] = $open_door_type; //1人脸开门 2远程开门
            $face_device = D('House_face_device')->where(['village_id' => $village_id, 'device_status' => 1])->find();
            if ($face_device && $face_device == 1) {
                $share_arr['open_type'] = 1;
            } else {
                $share_arr['open_type'] = 2;
            }
        }
        $share_arr['is_open_door'] = $is_open_door;//业主是否允许开门
        $share_arr['face_url'] =  $this->config['site_url'].D('House_village')->base_url.'pages/village/my/faceAccessControl?type=1&village_id='.$village_id.'&uid='.$uid;
        $face = D('House_face_img')->where(['uid'=>$uid,'status'=>['neq',1]])->count();
        if($face){
            $share_arr['face_status'] = '已上传';
        }else{
            $share_arr['face_status'] = '未上传';
        }
        $user_info = D('User')->where(['uid'=>$this->_uid])->field('nickname,phone')->find();
        $share_arr['user_phone'] = $user_info['phone'];
        $share_arr['user_name'] = $user_info['nickname'];
        $is_face = $this->config['is_face'];
        $share_arr['is_face'] = $is_face;
        $this->returnCode(0, $share_arr);
    }
    public function check_village_session_visitor($village_id, $pigcms_id)
    {
        if (!empty($village_id)) {
            //$where['uid'] = $this->_uid;
            $where['village_id'] = $village_id;
            $where['pigcms_id'] = $pigcms_id;
//            $where['type'] = ['in',[0,1,2,3]];
            $House_village_user_bindModel = D('House_village_user_bind');
            $bind_village_list = $House_village_user_bindModel->field(true)->where($where)->order('`pigcms_id` DESC')->select();

            if (!$bind_village_list) {
                $bind_village_list = $House_village_user_bindModel->where(array('uid' => $this->_uid, 'village_id' => $village_id, 'parent_id' => array('neq', 0)))->order('`pigcms_id` DESC')->select();
                if (!$bind_village_list) {
                    $bind_village_list = $House_village_user_bindModel->field(true)->where(array('uid' => $bind_village_list[0]['parent_id'], 'village_id' => $village_id))->order('`pigcms_id` DESC')->select();
                }
            }
            if (!empty($bind_village_list)) {
                if (count($bind_village_list) == 1) {
                    return $bind_village_list[0];
                } else {
                    return array();
                }
            }
        } else {
            return array();
        }
    }
    public function add_visitor()
    {
//        $base_url = D('House_village')->base_url;
//        $url = $this->config['site_url'].'/index.php?c=Recognition&a=get_own_qrcode_html&down=true&qrCon=';
//
//        $qrcode_url = $url.$this->config['site_url'].$base_url.'pages/village/my/shareVisitor?visitor_id=1&pigcms_id=1';
//        $img_url = $this->config['site_url'].U('get_own_qrcode',array('qrCon'=>urlencode(htmlspecialchars_decode($qrcode_url)),'size'=>$_GET['size'],'down'=>$_GET['down']));
//        $arr['qrcode'] = $img_url;
//
//        $this->returnCode(0, $arr);
//die;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        if(empty(I('visitor_name'))){
            $this->returnCodeError('访客姓名必须填');
        }

        if(empty(I('visitor_phone'))){
            $this->returnCodeError('访客联系方式必须填');
        }
        if (empty(I('add_time'))){
            $this->returnCodeError('到访时间不能为空');
        }
        $bind_info = $this->check_village_session_visitor($village_id, $pigcms_id);
        if (!in_array($bind_info['type'],[0,3])) {
            $this->returnCodeError('您当前不是业主身份无法使用该功能');
        }
        if ($bind_info['name']=='测试业主' && $bind_info['address']=='测试业主之家' && !$bind_info['vacancy_id']) {
            $this->returnCodeError('您当前是体验身份无法使用该功能');
        }

        if(!$bind_info){
            $this->returnCodeError('未到对应业主');
        }
        if(!$bind_info['single_id']){
            $single_id = D('House_village_floor')->where(['village_id'=>$bind_info['village_id'],'floor_id'=>$bind_info['floor_id']])->getField('single_id');
            D('House_village_user_bind')->where(['pigcms_id'=>$bind_info['pigcms_id']])->data(['single_id'=>$single_id])->save();
        }
        //2020/12/16 start
        $data['single_id'] =$bind_info['single_id']?$bind_info['single_id']:$single_id;
        $data['floor_id'] = $bind_info['floor_id'];
        $data['layer_id'] = $bind_info['layer_id'];
        $data['vacancy_id'] = $bind_info['vacancy_id'];
        //end
        $data['owner_name'] = $bind_info['name'];  //业主名称
        $data['owner_phone'] = $bind_info['phone'];//业主手机号
        $data['owner_address'] = $bind_info['address'];

        $data['owner_uid'] = $bind_info['uid'];
        $data['village_id'] = $village_id;
        $data['visitor_name'] = I('visitor_name');
        $data['visitor_phone'] = I('visitor_phone');
        $data['status'] = 3;//通行状态  未到访
        $data['visitor_sex'] = I('visitor_sex','');
        $data['is_car'] = I('is_car','');
        if(I('is_car') == 1){
            if(empty(I('car_id'))){
                $this->returnCodeError('车牌号不能为空');
            }
            $data['car_id'] = I('car_id','');
        }
        $data['is_park_rate'] = I('is_park_rate','');//预存停车费
        if(I('is_park_rate') == 1){
            if(empty(I('park_rate'))){
                $this->returnCodeError('预存停车费不能为空');
            }
            $data['park_rate'] = I('park_rate','');
        }
        if(empty(I('add_time'))){
            $this->returnCodeError('请选择到访时间');
        }
        $data['is_open_door'] = I('is_open_door');
        $data['add_time'] = strtotime(I('add_time'));

        $database_house_village_visitor = D('House_village_visitor');
        $share_data = array(
            'share_uid'=>$bind_info['uid'],
            'share_use_day'=>I('add_time'),
        );
        $door_share_id = D('House_village_bind_share')->add_visitor_share($village_id,$share_data);
        if($door_share_id){
            $data['door_share_id'] = $door_share_id;
        }
        //给访客创建小区身份用户
        $address_arr = [
            'single_id'=>$bind_info['single_id'],
            'floor_id'=>$bind_info['floor_id'],
            'layer_id'=>$bind_info['layer_id'],
            'vacancy_id'=>$bind_info['vacancy_id'],
        ];
        $user_bind = $this->bind_user($village_id,$data['visitor_phone'],$data['visitor_name'],$address_arr);
        $data['uid'] = $this->_uid;
        $data['visitor_bind_id'] = $user_bind['bind_id'];

        $res = $database_house_village_visitor->data($data)->add();
        if($res){
            $arr['visitor_id'] = $res;
            //给访客添加开门时间限制


            $user_bind_data['property_starttime'] = strtotime(I('add_time'));
            $user_bind_data['property_endtime'] = strtotime(I('add_time').' 23:59:59');
            $user_bind_data['id_card'] = I('id_card','');
            D('House_village_user_bind')->where(['pigcms_id'=>$user_bind['bind_id'],'type'=>6])->data($user_bind_data)->save();

            $open_door_type = D('House_village_about_config')->where(['village_id' => $village_id])->getField('open_door_type');
            if($open_door_type == 1) { //1人脸开门 2远程开门
                //需要调用人脸同步
                $location = ['floor_'.$data['floor_id']];
                $face_device = D('House_face_img')->face_user_to_device($user_bind['bind_id'], $village_id, $location);
                if ($face_device) {
                    $wheres['pigcms_id'] = $pigcms_id;
                    $data_bind = [
                        'face_img_status' => '0',
                        'add_face_time' => time(),
                    ];
                    D('House_village_user_bind')->where($wheres)->data($data_bind)->save();
                }
            }

            $this->returnCode(0, $arr);
        }else{
            $this->returnCodeError("添加失败，请重试。");
        }


    }
    //绑定用户
    public function bind_user($village_id,$phone,$name,$address_arr)
    {
        $map['phone'] = $phone;
        $map['village_id'] = $village_id;
        $map['type'] = 6;
        $user_bind = D('House_village_user_bind')->where($map)->field('pigcms_id,uid')->find();
        if(!$user_bind){
            $userInfo = D('User')->where(['phone'=>$phone])->field('uid,phone')->find();
            if(!$userInfo)
            {
                $uid = D('User')->add(['phone'=>$phone,'nickname'=>$name]);
            }else{
                $uid = $userInfo['uid'];
            }
            $arr = [
                'village_id'=>$village_id,
                'uid'=>$uid,
                'phone'=>$phone,
                'name'=>$name,
                'type'=>6,
                'usernum'=>rand(1000,9999).'-'.time(),
                'single_id'=>$address_arr['single_id'],
                'floor_id'=>$address_arr['floor_id'],
                'layer_id'=>$address_arr['layer_id'],
                'vacancy_id'=>$address_arr['vacancy_id'],
            ];
            $pigcms_id = D('House_village_user_bind')->add($arr);
        }else{
            if(!$user_bind['uid']){
                $userInfo = D('User')->where(['phone'=>$phone])->field('uid,phone')->find();
                if($userInfo){
                    $uid = $userInfo['uid'];
                }else{
                    $uid = D('User')->add(['phone'=>$phone,'nickname'=>$name]);
                    D('House_village_user_bind')->where(['pigcms_id'=>$user_bind['pigcms_id']])->data(['uid'=>$uid])->save();
                }
            }else{
                $uid = $user_bind['uid'];
            }
            $pigcms_id = $user_bind['pigcms_id'];
        }
        $data['uid'] = $uid;
        $data['bind_id'] = $pigcms_id;

        return $data;
    }
    public function visitor_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $visitor_id = I('visitor_id');
        $base_url = D('House_village')->base_url;
        $qrcode_url = $this->config['site_url'] . $base_url . 'pages/village/visitorPass/visitorinfo?village_id='.I('village_id').'&pigcms_id='.I('pigcms_id').'&visitor_id='.I('visitor_id');
        if(empty($visitor_id)){
            $this->returnCodeError('访客通行内容不存在');
        }
        $pigcms_id = I('pigcms_id', '');//户号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $database_house_village_visitor = D('House_village_visitor');
        $res = $database_house_village_visitor->where(array('id'=>$visitor_id))->find();
        $arr = [];
        if($res['owner_uid'] != $this->_uid){
            //处理绑定人脸开门
            D('House_village_bind_share')->bind_share($res['door_share_id'], $this->_uid);
            $arr['edit_phone_status'] = true;
        }else{
            $arr['edit_phone_status'] = false;
        }
        if(empty($res)){
            $this->returnCodeError('访客开门内容不存在');
        }
        $House_village_user_bindModel = D('House_village_user_bind');
        $bind_info = $House_village_user_bindModel->get_one_by_bindId($pigcms_id);
        if(empty($bind_info)){
            $this->returnCodeError('房间信息不存在!');
        }
        $house_village_info = M('House_village')->where(array('village_id' => $res['village_id']))->field('village_name,village_address,long,lat')->find();

        $arr['village_address'] = $house_village_info['village_address'];//小区地址
        $arr['village_lng'] = $house_village_info['long'];//小区经纬度
        $arr['village_lat'] = $house_village_info['lat'];//小区经纬度
        $arr['village_name'] = $house_village_info['village_name']; // 小区名称

        if ($arr['village_lat'] && $arr['village_lng']) {
            $longlatClass = new longlat();
            $longlat = $longlatClass->baiduToGcj02($arr['village_lat'],$arr['village_lng']);
            $arr['village_lng_gcj02'] = $longlat['lng'];//腾讯地图的坐标 经纬度
            $arr['village_lat_gcj02'] = $longlat['lat'];//腾讯地图的坐标 经纬度
        }

        $arr['visitor_id'] = $res['id'];//id
        $arr['visitor_name'] = $res['visitor_name']?$res['visitor_name']:'';//访客姓名
        $arr['visitor_phone'] = $res['visitor_phone']?$res['visitor_phone']:'';//访客手机号
        $arr['car_id'] = $res['car_id']?$res['car_id']:'';//访客车牌号
        if ($res['add_time']) {
            $arr['visitor_time'] = date('Y/m/d',$res['add_time']);//访客来访时间
        } else {
            $arr['visitor_time'] = '';//访客来访时间
        }
        $arr['add_time'] = '门禁时间:'.date('Y.m.d',$res['add_time']);//门禁时间
        $arr['owner_name'] = $res['owner_name']?$res['owner_name']:'';//业主姓名
        $arr['owner_phone'] = $res['owner_phone']?$res['owner_phone']:'';//业主电话
        $arr['owner_address'] = $res['owner_address']?$res['owner_address']:'';//业主地址
        $arr['room'] = $bind_info['address']?$bind_info['address']:'';//房间地址
        $arr['visitor_sex'] = $res['visitor_sex']?$res['visitor_sex']:'';//性别
        $arr['is_car'] = $res['is_car']?$res['is_car']:'';//是否驾车
        $arr['is_open_door'] = $res['is_open_door']?$res['is_open_door']:'';//是否有开门权限

        /*$weixin_bind = D('Weixin_bind')->where(array('mer_id' => $house_village_info['property_id'], 'type' => 2))->find();
        if($weixin_bind){
            $arr['qrcode_url'] = $this->config['site_url'].'/index.php?c=Image&a=wx_image_download&url='.urlencode($weixin_bind['qrcode_url']).'&path='.$house_village_info['property_id'];
        }else{
            $pay_qrcode_url= $qrcode_return = D('Recognition')->get_tmp_qrcode((2600000000 + $pigcms_id));
            //二维码
            if($pay_qrcode_url['error_code'] == false){
//            $arr['qrcode_url'] = $pay_qrcode_url['ticket']; //暂时不需要处理访客登记的页面
                $arr['qrcode_url'] = $this->config['wechat_qrcode'];
            }else{
                $arr['qrcode_url'] = $this->config['wechat_qrcode'];
            }
        }*/
        $arr['qrcode_url'] = $this->config['site_url'].U('get_own_qrcode',array('qrCon'=>urlencode(htmlspecialchars_decode($qrcode_url))));
        $visitor_count = $database_house_village_visitor->where(array('owner_uid'=>$this->_uid))->count();
        if($visitor_count == 0){
            $arr['visitor_status'] = true;
        }else{
            $arr['visitor_status'] = false;
        }
        $arr['qrcode_path_url'] = $qrcode_url;
        //start 2020/12/7 访客开门方式 （1人脸开门 2远程开门)
        //访客开门方式
        $open_door_type = D('House_village_about_config')->where(['village_id' => $res['village_id']])->getField('open_door_type');
        $arr['open_door']['open_door_type'] = (int)$open_door_type;//1人脸开门 2远程开门
        //人脸门禁
        $face_device = D('House_face_device')->where(['village_id' => $res['village_id'],'device_status'=>1])->count();
        //蓝牙门禁
        $door_bluetooth = D('house_village_door')->where(['village_id' => $res['village_id'],'door_status'=>1])->count();
        //如果访客开门方式设置人脸开门且有蓝牙门禁时
        if( $open_door_type==1){
            if($door_bluetooth && $face_device){
                $arr['open_door']['face_device_type'] =2; //蓝牙开门、人脸开门都有 (有去开门按钮)
//                $arr['open_door']['face_device_text'] ='蓝牙门禁';
            }elseif($face_device){
                $arr['open_door']['face_device_type'] =3;//没有蓝牙开门、只有人脸开门（录入人脸）
            }else{
                $arr['open_door']['face_device_type'] =0;//蓝牙开门、人脸开门都没有
            }
        }else{
            if($face_device){
                $arr['open_door']['face_device_type'] =1; //原有远程开门
            }else{
                $arr['open_door']['face_device_type'] =0;//蓝牙开门、人脸开门都没有
            }
        }
        //end
        $face = D('House_face_img')->where(['uid'=>$this->_uid,'status'=>['neq',1]])->count();
        if($face){
            $arr['face_status'] = '已上传';
        }else{
            $arr['face_status'] = '未上传';
        }
        $arr['share_img'] = $this->config['site_url'] . '/static/wxapp/visitor_open.png';
        $arr['share_wx'] = $this->config['pay_wxapp_important'] && $this->config['pay_wxapp_username'] ? 'wxapp' : 'h5';
        $arr['userName'] = $this->config['pay_wxapp_username'];
        $this->returnCode(0, $arr);
    }
    //修改车牌号或者访客姓名和手机号
    public function edit_visitor_car()
    {
        $visitor_id = I('visitor_id');
        if(empty($visitor_id)){
            $this->returnCodeError('访客通行id不存在');
        }
        $car_id = I('car_id');
        $type = I('type',0);
        $visitor_name = I('visitor_name');
//        $visitor_phone = I('visitor_phone');
        if($type == 1){//修改用户信息
            $data['visitor_name'] = $visitor_name;
            //$data['visitor_phone'] = $visitor_phone;
        }else{
            $data['car_id'] = $car_id;
        }
        $database_house_village_visitor = D('House_village_visitor');
        $res = $database_house_village_visitor->where(array('id'=>$visitor_id))->data($data)->save();
//        if($res){
        $this->returnCodeOk('修改成功');
//        }else{
//            $this->returnCodeOk('修改失败');
//        }

    }

    //访客通行
    public function visitor_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $page = I('page',1);
        //业务处理
        $arr = [];
        $database_house_village_visitor = D('House_village_visitor');
        $bind_info = $this->check_village_session($village_id, $pigcms_id);
        $arr['owner_name'] = $bind_info['name'];
        $arr['owner_phone'] = $bind_info['phone'];
//        $arr['address'] = $bind_info['address'];
        $arr['address'] = D('House_village')->get_single_floor_room($bind_info['single_id'],$bind_info['floor_id'],$bind_info['layer_id'],$bind_info['vacancy_id'],$bind_info['village_id']);
        $has_visitor = $this->getHasConfig($village_id, 'has_visitor');
        $visitor_type = $database_house_village_visitor->visitor_type;

        if($has_visitor){
            $where['village_id'] = $village_id;
            $where['owner_uid'] = $this->_uid;
            $where['status'] = 0;
            $lists = $database_house_village_visitor->house_village_visitor_page_list_api($where,true,'id desc',20,$page);
            $status_desc =  array('未通行','已通行（业主）','已通行（小区）','未到访','已到访');
            $dataList = [];
            if($lists){
                foreach($lists as $k=>$v){
                    $list['id'] = $v['id'];
                    $list['owner_uid'] = $v['owner_uid'];
                    $list['visitor_name'] = $v['visitor_name'];
                    $list['visitor_phone'] = $v['visitor_phone'];
                    $list['add_time'] = $v['add_time'] == 0?'':date('Y-m-d H:i:s',$v['add_time']);
                    $list['pass_time'] = $v['pass_time'] == 0 ? '':date('Y-m-d H:i:s',$v['pass_time']);//放行时间
                    $list['status'] = $v['status'];
                    $list['statusDesc'] = $status_desc[$v['status']];
                    $list['memo'] = $v['memo'];
                    $list['visitor_type'] = $v['visitor_type'];
                    $list['visitor_type_desc'] = $visitor_type[$v['visitor_type']];
                    $dataList[] = $list;
                }
            }
            $arr['dataList'] = $dataList;
            if (in_array($bind_info['type'],[0,3])) {
                $arr['is_owner'] = true;
            } else {
                $arr['is_owner'] = false;
                $arr['msg'] = '您当前不是业主身份无法使用该功能';
            }
            $arr['is_owner'] = true;

            $this->returnCode(0, $arr);
        }else{
            $this->returnCode('20090176');
        }
    }

    //确认通行
    public function chk_visitor_info()
    {
        $id = I('id');
        if (!$id) {
            $this->returnCode('20090171');
        }
        $database_house_village_visitor = D('House_village_visitor');
        $where['id'] = $id;
        $data['status'] = 1;
        $data['pass_time'] = time();
        $result = $database_house_village_visitor->where($where)->save($data);
        if (!$result) {
            $this->returnCode('20120040');
        } else {
            $this->returnCodeOk('放行成功');
        }
    }

    public function visitor_history_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $page = I('page',1);
        $arr = [];

        $bind_info = $this->check_village_session($village_id, $pigcms_id);
        if (!in_array($bind_info['type'],[0,3])) {
            $this->returnCodeError('您当前不是业主身份无法使用该功能');
        }

        $arr['owner_name'] = $bind_info['name'];
        $arr['owner_phone'] = $bind_info['phone'];
//        $arr['address'] = $bind_info['address'];
        $arr['address'] = D('House_village')->get_single_floor_room($bind_info['single_id'],$bind_info['floor_id'],$bind_info['layer_id'],$bind_info['vacancy_id'],$bind_info['village_id']);
        $database_house_village_visitor = D('House_village_visitor');
        $visitor_type = $database_house_village_visitor->visitor_type;
        $has_visitor = $this->getHasConfig($village_id, 'has_visitor');
        if($has_visitor){
            $where['village_id'] = $village_id;
            $where['owner_uid'] = $this->_uid;
            $where['status'] = array('neq',0);
            $lists = $database_house_village_visitor->house_village_visitor_page_list_api($where,true,'id desc',20,$page);
            $status_desc = array('未通行','已通行（业主）','已通行（小区）','未到访','已到访');
            $dataList = [];
            if($lists){
                foreach($lists as $k=>$v){
                    $list['id'] = $v['id'];
                    $list['owner_uid'] = $v['owner_uid'];
                    $list['visitor_name'] = $v['visitor_name'];
                    $list['visitor_phone'] = $v['visitor_phone'];
                    $list['add_time'] = $v['add_time'] == 0?'':date('Y-m-d H:i:s',$v['add_time']);
                    $list['pass_time'] = $v['pass_time'] == 0 ? '':date('Y-m-d H:i:s',$v['pass_time']);//放行时间
                    $list['status'] = $v['status'];
                    $list['car_id'] = $v['car_id']?$v['car_id']:'';
                    $list['statusDesc'] = $status_desc[$v['status']];
                    $list['memo'] = $v['memo'];
                    $list['visitor_type'] = $v['visitor_type'];
                    $list['visitor_type_desc'] = $visitor_type[$v['visitor_type']];
                    $dataList[] = $list;
                }
            }
            $arr['dataList'] = $dataList;

            $this->returnCode(0, $arr);
        }else{
            $this->returnCode('20090176');
        }

    }


    public function my_bbs_list_new(){
        $village_id = I('village_id',0);
        $village_type = I('village_type','house');
        $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);

        $aPage	=	I('page',1);

        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $arr = [];
        $newBbsAricleList	=	M('Bbs_aricle')->order('aricle_sort desc,update_time desc')->page($aPage,10)->where(array('bbs_id'=>$aBbs['bbs_id'],'aricle_status'=>1,'uid'=>$this->_uid))->select();
        $dataList = [];
        if($newBbsAricleList){
            foreach($newBbsAricleList as $k=>&$v){
                //	查找发布文章的用户
                $user = D('User')->field(array('uid','nickname','last_time','avatar'))->where(array('uid'=>$v['uid']))->find();
                if($user['avatar']){
                    $user['avatar'] = replace_file_domain($user['avatar']);
                }else{
                    $user['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                }

                //	查找文章所属分类
                $cate	=	D('Bbs_category')->field(array('cat_id','cat_name'))->where(array('cat_id'=>$v['cat_id']))->find();

                $aricle_img = explode(';',$v['aricle_img']);
                $tmp_aricle_img = array();
                $img_num = count($aricle_img);
                if (!$img_num) {
                    $img_num = 0;
                }
                if ($img_num <= 1) {
                    $fill = '';
                    $width = 400;
                    $height = 400;
                } else {
                    $fill = 'fill';
                    $width = 200;
                    $height = 200;
                }
                foreach($aricle_img as $img){
                    if(!empty($img)){
                        $tmp_aricle_img[] = thumb_img($img, $width, $height, $fill);
                    }
                }
                $aricle_img	=	$tmp_aricle_img;
                if($v['address']){
                    if(strpos($v['address'], 'a:') !== false && strpos($v['address'], ':{s:') !== false){
                        //老数据
                        $address	=	unserialize(html_entity_decode($v['address']));//兼容之前的数据
                    }else{
                        //新数据
                        $address	=	$v['address'];
                    }
                }else{
                    $address = "";
                }
                M('Bbs_aricle')->where(array('aricle_id'=>$v['aricle_id']))->setInc('browse_num');
                if($this->_uid){
                    $mezan_num = D('Bbs_praise')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
                    $comment_num = D('Bbs_comment')->where(array('aricle_id'=>$v['aricle_id'],'uid'=>$this->_uid))->count();
                    if($mezan_num > 0){
                        $mezan = 1;//已赞
                    }else{
                        $mezan = 0;//未赞
                    }
                    if($comment_num > 0){
                        $comment_num = 1;//已评论
                    }else{
                        $comment_num = 0;//未评论
                    }
                }else{
                    $mezan = 0;//未赞
                    $comment_num = 0;//未评论
                }

                $list = array(
                    'aricle_id'=>$v['aricle_id'],
                    'user'=>$user,
                    'cate'=>$cate,
                    'aricle_title' => $v['aricle_title'],
                    'aricle_img' =>$aricle_img,
                    'address'=>$address,
                    'browse_num'=>$v['browse_num'],
                    'aricle_praise_num'=>$v['aricle_praise_num'],
                    'create_time'=>date('m-d H:s',$v['create_time']),
                    'update_time'=>date('m-d H:s',$v['update_time']),
                    'mezan'=>$mezan,
                    'comment_num'=>$comment_num,
                    'img_num'=>$img_num,
                );
                $dataList[] = $list;

            }
            foreach($dataList as $k1=>&$v1){
//                $aZanList	=	D('Bbs')->bbsAricleGetZan($v1['aricle_id'],1,8);
//                if($aZanList){
//                    foreach($aZanList as $k2=>&$v2){
//                        if($v2['create_time']){
//                            unset($v2['create_time']);
//                        }
//                        if($v2['uid']['last_time']){
//                            unset($v2['uid']['last_time']);
//                        }
//                        if($v2['uid']['avatar']){
//                            $v2['uid']['avatar'] = replace_file_domain($v2['uid']['avatar']);
//                        }else{
//                            $v2['uid']['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
//                        }
//                        $v1['aZanList'][] = $v2;
//                    }
//                }else{
//                    $v1['aZanList'] = [];
//                }
                //评论列表
//                $aComment	=	D('Bbs')->bbsAricleCommentNew($v1['aricle_id'],1,3);
//                $where = array('aricle_id'=>$v1['aricle_id'],'comment_status'=>1);
//                $comment_sum = M('Bbs_comment')->where($where)->count();
//                if($comment_sum > 3){
//                    $v1['comment_sum'] = 1;
//                }else{
//                    $v1['comment_sum'] = 0;
//                }
//                $d_user = D('User');
//                if($aComment){
//                    foreach($aComment as $kkk=>&$vvv){
//
//                        $vvv['create_time'] = date('m-d H:s',$vvv['create_time']);
//                        if ($vvv['comment_fid']>0) {
//                            $comment = M('Bbs_comment')->where(array('comment_id'=>$vvv['comment_fid']))->find();
//                            $nickname = $d_user->where(array('uid'=>$comment['uid']))->getField('nickname');
//                            if (!$nickname) {
//                                $nickname = '';
//                            }
//                            $vvv['comment_fid_nickname'] = $nickname;
//                        }
//                        if(empty($vvv['uid']['avatar'])){
//                            $vvv['uid']['avatar']	=	$this->config['site_url'].$this->urlTot;
//                        } else {
//                            $vvv['uid']['avatar']	= replace_file_domain($vvv['uid']['avatar']);
//                        }
//                    }
//                    $v1['aComment'] = $aComment;
//                }else{
//                    $v1['aComment'] = [];
//                }
            }
        }
        $arr['dataList'] = $dataList;
        $bind_info = $this->check_village_session($village_id, I('pigcms_id'));
        $meComent_num = 0;
        $meZan_num = 0;
        if($bind_info){
            $where['_string'] = " create_time >".$bind_info['message_time']." AND uid !=".$this->_uid;
            if($this->_uid){

                $village_type = I('village_type','house');
                $aBbs	=	D('Bbs')->isVillage($village_id,$village_type);
                $aBbsAricle	=	M('Bbs_aricle')->where(array('uid'=>$this->_uid,'aricle_status'=>1,'bbs_id'=>$aBbs['bbs_id']))->select();
                if($aBbsAricle){
                    $aricle = [];
                    foreach($aBbsAricle as $k=>$value){
                        $aricle[] = $value['aricle_id'];
                    }
                    $where['aricle_id'] = array('in',$aricle);
                    $mezan_num = D('Bbs_praise')->where($where)->count();

                    if($mezan_num > 0){
                        $meZan_num = $mezan_num;
                    }else{
                        $meZan_num = 0;
                    }
                    $comment_num = D('Bbs_comment')->where($where)->count();
                    if($comment_num > 0){
                        $meComent_num =  $comment_num;
                    }else{
                        $meComent_num =  0;
                    }

                    $user_praise = D('Bbs_praise')->where($where)->order('create_time desc')->limit(1)->find();
                    $user_comment = D('Bbs_comment')->where($where)->order('create_time desc')->limit(1)->find();

                    if($user_praise && $user_comment){
                        if(intval($user_praise['create_time']) > intval($user_comment['create_time'])){
                            $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_praise['uid']))->find();
                            if($user['avatar']){
                                $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                            }else{
                                $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                            }
                        }else{
                            $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_comment['uid']))->find();
                            if($user['avatar']){
                                $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                            }else{
                                $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                            }
                        }
                    }elseif($user_praise && empty($user_comment)){
                        $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_praise['uid']))->find();
                        if($user['avatar']){
                            $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                        }else{
                            $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                        }
                    }elseif(empty($user_praise) && $user_comment){
                        $user = D('User')->field(array('avatar'))->where(array('uid'=>$user_comment['uid']))->find();
                        if($user['avatar']){
                            $user_message_avater['avatar'] = replace_file_domain($user['avatar']);
                        }else{
                            $user_message_avater['avatar'] = $this->config['site_url'].$this->urlTot;
                        }
                    }else{
                        $user_message_avater['avatar'] = '';
                    }
                }
            }else{
                $meZan_num = 0;
                $meComent_num =  0;
            }
            $House_village_user_bindModel = D('House_village_user_bind');
            if($aPage >= 2){
                $House_village_user_bindModel->where(array('uid'=>$this->_uid,'pigcms_id'=>$bind_info['pigcms_id'],'village_id'=>$village_id))->data(array('message_time'=>time()))->save();
            }

        }

        $arr['totle'] =  $meComent_num+$meZan_num;
        $arr['user_message_avater'] =  $user_message_avater['avatar'];
        $this->returnCode(0,$arr);

    }

    public function delete_bbs_list_new()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

//        $pigcms_id = I('pigcms_id', '');//房间号
//        if (empty($pigcms_id)) {
//            $this->returnCode('20120004');
//        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $aricle_id = I('aricle_id');
        if(empty($aricle_id)){
            $this->returnCode('30000003');
        }

        $findCat_id = M('Bbs_aricle')->where(array('aricle_id' => $aricle_id,'uid'=>$this->_uid))->delete();
        if($findCat_id){
            M('Bbs_comment')->where(array('aricle_id' => $aricle_id,'uid'=>$this->_uid))->delete();
            D('Bbs_praise')->where(array('aricle_id' => $aricle_id,'uid'=>$this->_uid))->delete();
            $this->returnCodeOk(L_('删除成功!'));
        }else{
            $this->returnCodeOk(L_('删除失败!'));
        }


    }

    public function my_web_bbs_aricele_details()
    {
        $arr = array();
        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $village_id = I('village_id');
        $aricle_id = I('aricle_id', 109);
        $page = I('page', 1);
        $zanPageNumber = I('zanPageNumber', 1);
        if (empty($aricle_id)) {
            $this->returnCode('30000003');
        }
        //M('Bbs_aricle')->where(array('aricle_id' => $aricle_id))->setInc('browse_num');
        $cat_id = I('cat_id', 0);
        if (empty($cat_id)) {
            $cat_id = I('cat_id', 0);
        }
        if (empty($cat_id)) {
            $findCat_id = M('Bbs_aricle')->field('cat_id')->where(array('aricle_id' => $aricle_id))->find();
            $cat_id = $findCat_id['cat_id'];
        }
        $cateName = M('Bbs_category')->field('cat_name')->where(array('cat_id' => $cat_id))->find();

        $status = I('status', 2);
        if ($this->_uid) {
            $mezan_num = D('Bbs_praise')->where(array('aricle_id' => $aricle_id, 'uid' => $this->_uid))->count();
            if ($mezan_num) {
                if ($mezan_num > 0) {
                    $mezan = 1;//已赞
                } else {
                    $mezan = 0;//未赞
                }
            } else {
                $mezan = 0;//未赞
            }
        }


        $aDetails = D('Bbs')->bbsAricleDetailsNew($aricle_id);
        if ($aDetails['uid']['uid'] == $this->_uid) {
            $is_uid = 1;
        } else {
            $is_uid = 2;
        }
        if ($aDetails && is_array($aDetails)) {
            $aDteais = $this->bbsAricleFormatNew(array($aDetails));


            $aComment = D('Bbs')->bbsAricleComment($aricle_id, $page, 9999);
            $d_user = D('User');
            if ($aComment['status'] != 0) {
                foreach ($aComment['list'] as $k => $v) {
                    if (empty($v['uid']['avatar'])) {
                        $aComment['list'][$k]['uid']['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
                    } else {
                        $aComment['list'][$k]['uid']['avatar'] = replace_file_domain($aComment['list'][$k]['uid']['avatar']);
                    }

                    if ($v['comment_fid'] > 0) {
//                        $v['comment_id']
                        $comment = M('Bbs_comment')->where(array('comment_id' => $v['comment_fid']))->find();
                        $nickname = $d_user->where(array('uid' => $comment['uid']))->getField('nickname');
                        if (!$nickname) {
                            $nickname = '';
                        }
                        $aComment['list'][$k]['comment_fid_nickname'] = $nickname;
                    }
                    if ($this->_uid) {
                        if ($v['uid']['uid'] == $this->_uid) {
                            $aComment['list'][$k]['uid']['status'] = 1;
                        } else {
                            $aComment['list'][$k]['uid']['status'] = 2;
                        }
                    } else {
                        $aComment['list'][$k]['uid']['status'] = 2;
                    }

                    $aComment['list'][$k]['create_time'] = date('m-d H:i', $aComment['list'][$k]['create_time']);
                }
            }
        }

        $aZanList = D('Bbs')->bbsAricleGetZan($aricle_id, $zanPageNumber, 9999);

        $tmp_aZanList = array();
        foreach ($aZanList as $k => $v) {
            $tmp_aZanList[] = $v;
        }
        $aZanList = $tmp_aZanList;
        foreach ($aZanList as $k => $v) {
            if ($this->_uid) {
                if ($this->_uid == $v['uid']['uid']) {
                    $exist = 1;
                    break;
                } else {
                    $exist = 0;
                }
            } else {
                $exist = 0;
            }

        }

        if ($aDteais[0]['type'] == 1) {
            $activity_apply_num = D('Bbs_activity_apply')->where(array('bbs_id' => $aDteais[0]['aricle_id'], 'is_del' => 0))->count();
            $aDteais[0]['activity_apply_num'] = $activity_apply_num;
        }

        if ($this->_uid) {
            $database_bbs_activity_apply = D('Bbs_activity_apply');
            $is_bbs_activity_apply = ($database_bbs_activity_apply->where(array('aricle_id' => $_GET['aricle_id'], 'uid' => $this->_uid))->count()) ? true : false;
        } else {
            $is_bbs_activity_apply = false;
        }


        $arr = array(
            'aricle_id' => $aricle_id,
            'mezan' => $mezan,
            'cat_id' => $cat_id,
            'status' => $aricle_id,
            'village_id' => $village_id,
            'index' => $cateName['cat_name'],
            'aDetails' => $aDteais[0],
            'is_uid' => $is_uid,
            'aComment' => $aComment['list'],
            'aZanList' => $aZanList,
            'exist' => $exist,
            'img' => $this->imgGet(),
            'page' => $page,
            'is_bbs_activity_apply' => $is_bbs_activity_apply,
        );


        $this->returnCode(0, $arr);
    }


    public function service_list(){
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $userinfo = D('User')->get_user($this->_uid); //===>郭先森===>传入uid

        $page = I('page',1);
        $id = I('id');
        if(empty($id)){
            $this->returnCode('30000006');
        }
        $arr = [];
        $database_house_service_info = M('House_service_info');
        $return['count'] = $database_house_service_info->where(array('cat_id'=>$id,'status'=>'1'))->count();
        if($return['count'] > ($page-1)*10){
            $return['list'] = $database_house_service_info->field('`id`,`title`,`phone`,`img_path`,`url`')->where(array('cat_id'=>$id,'status'=>'1'))->order('sort DESC,id ASC')->limit((($page-1)*10).',10')->select();
            foreach($return['list'] as &$serviceValue){
                if(!$serviceValue['phone']){
                    $serviceValue['phone'] = '';
                }
                if(!empty($serviceValue['img_path'])){
                    $serviceValue['img_path'] = file_domain().'/upload/service/'.$serviceValue['img_path'];
                }else{
                    $serviceValue['img_path'] = '';
                }
                $tmpLbs = wapLbsTranform($serviceValue['url'],array('title'=>$serviceValue['title'],'pic'=>$serviceValue['img_path'],'phone'=>$serviceValue['phone']),true);
                if(is_array($tmpLbs)){
                    $serviceValue['url'] = $tmpLbs['url'];
                    $long_lat = D('User_long_lat')->getLocation($userinfo['openid']);
                    if($long_lat){
                        import('@.ORG.longlat');
                        $longlat_class = new longlat();
                        $serviceValue['range'] = $longlat_class->GetDistanceMToKm($long_lat['lat'],$long_lat['long'],$tmpLbs['lat'],$tmpLbs['long'],true);
                    }
                }
            }
        }else{
            $return['list'] = array();
        }
        $arr['list'] = $return['list'];
        $this->returnCode(0, $arr);

    }

    //我的小区列表
    public function my_village_list_old(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $now_user = D('User')->get_user($this->_uid);
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        if($wxapp_own_village_id){
            $village_lists = M('House_village')->where(['property_id'=>$wxapp_own_village_id,'status'=>1])->field('village_id')->select();
            if($village_lists){
                $village_id = '';
                foreach ($village_lists as $v){
                    $village_id .= $v['village_id'].',';
                }
                $village_id = rtrim($village_id,',');
            }else{
                $village_id = 0;
            }
        }else{
            $village_id = 0;
        }

        //查询我的小区
        $my_village = [];
        $my_village['my_village_vacancy_data'] = [];
        //查询我的小区 应该从House_village_user_vacancy 这个表
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village_floor = D('House_village_floor');
        $database_village_list = D('House_village');
        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_unbind = D('House_village_user_unbind');
        $my_village_lists = $database_house_village_user_vacancy->get_my_village_lists($now_user['uid'],'','uid',$village_id);

        foreach($my_village_lists as $k=>&$v){
            if($now_user['avatar']){
                $v['avatar'] = replace_file_domain($now_user['avatar']);
            }else{
                $v['avatar'] = $this->config['site_url'].$this->urlTot;
            }
            $v['unbind_status'] = $database_house_village_user_unbind->where(array('type'=>array('in','0,3'),'village_id'=>$v['village_id'],'name'=>$v['name'] ,'phone'=>$v['phone'],'floor_id'=>$v['floor_id'],'room_id'=>$v['pigcms_id'],'uid'=>$v['uid'],'status'=>1))->count();

            //根据信息得到我所在房间的单元信息和小区信息
            $floor = $database_house_village_floor->get_unit_find($v['floor_id'] , 'village_id,floor_name,floor_layer,single_id');
            $village_info = $database_village_list->get_village_info($v['village_id'] , 'village_name,village_address');
            $v['village_name']        =  $village_info['village_name'];
//            $v['village_address']     =  $village_info['village_address'];
            $v['village_address']     =  D('House_village')->get_single_floor_room($v['single_id'],$v['floor_id'],$v['layer_id'],$v['vacancy_id'],$v['village_id']);
            $v['floor_name']          =  $floor['floor_name'];
            $v['floor_layer']         =  $floor['floor_layer'];

            $info_id = $database_house_village_user_bind->where(array('vacancy_id'=>$v['pigcms_id'] , 'village_id'=>$v['village_id'] , 'type'=>array("in","0,3") , 'status'=>1))->getField('pigcms_id');
            if ($info_id) {
                $v['bind_pigcms_id'] = $info_id;
            } else {
                $v['bind_pigcms_id'] = 0;
            }

            $single = M('House_village_single')->where(array('village_id'=>$v['village_id'],'id'=>$floor['single_id']))->find();
//            fdump(M('House_village_single')->_sql(),'guojie_villagea_my',1);
//            fdump($single,'guojie_villagea_my',1);
            if($single){
                $v['single_id'] = $single['id'];
                $v['single_name']         =  $single['single_name'];
            }else{
                $v['single_id'] = '';
                $v['single_name']         =  '';
            }

            //获取亲属/租客
            $v['child_list'] = $database_house_village_user_bind->get_my_room_user($v['pigcms_id']);
//            var_dump($v['child_list']);
            foreach($v['child_list'] as $k1=>&$v1){
                $child_now_user = D('User')->get_user($v1['uid']);
                if($child_now_user['avatar']){
                    $v1['child_avatar'] = replace_file_domain($child_now_user['avatar']);
                }else{
                    $v1['child_avatar'] = $this->config['site_url'].$this->urlTot;
                }


            }
        }
        $my_village_list_data_list = [];
//        $list['child_list'] = [];
        foreach($my_village_lists as $k2=>$v2){
            $list['pigcms_id'] = $v2['pigcms_id'];
            $list['village_name'] = $v2['village_name'];
            $list['village_address'] = $v2['village_address'];
            $list['floor_layer'] = $v2['floor_layer'];
            $list['floor_name'] = $v2['floor_name'];
            $list['layer'] = $v2['layer'];
            $list['room'] = $v2['room'];
            $list['single_name'] = $v2['single_name'];

            $list['name'] = $v2['name'];
            $list['avatar'] = $v2['avatar'];
            $list['usernum'] = $v2['usernum'];
            $list['floor_id'] = $v2['floor_id'];
            $list['village_id'] = $v2['village_id'];
            $list['bind_pigcms_id'] = $v2['bind_pigcms_id'];
            $list['status'] = $v2['status'];
            $list['unbind_status'] = ($v2['unbind_status'] > 0)?$v2['unbind_status']:'';
//             $list['room_address'] = $v2['village_name'].' '.$v2['single_name'].$v2['floor_name'].$v2['layer'].'#'.$v2['room'];

            $list['room_address'] = $v2['village_name'].' '.$v2['village_address'];
            if($v2['status'] == 0){
                $list['status_desc'] = '绑定失败';
                $list['del_status_desc'] = '重新绑定';
            }elseif($v2['status'] == 2){
                $list['status_desc'] = '申请中';
                $list['del_status_desc'] = '删除';

            }elseif($v2['status'] == 3){
                if($v2['unbind_status'] > 0){
                    $list['status_desc'] = '解绑中';
                }else{
                    $list['status_desc'] = '申请解绑';
                }
                $list['del_status_desc'] = '';
            }
            $list['child_list'] = [];
            foreach($v2['child_list'] as $k3=>$v3){
                $child_list['uid']=$v3['uid'];
                $child_list['pigcms_id']=$v3['pigcms_id'];
                $child_list['village_id']=$v3['village_id'];
                $child_list['name']=$v3['name'];
                $child_list['child_avatar']=$v3['child_avatar'];
                $child_list['type']=$v3['type'];
                if($v3['type'] == 0){
                    if($this->config['open_house_user_name']){
                        $child_list['type_desc'] = '房主&社长';
                    }else{
                        $child_list['type_desc'] = '房主';
                    }
                }elseif($v3['type'] == 1){
                    if($this->config['open_house_user_name']){
                        $child_list['type_desc'] = '亲友';
                    }else{
                        $child_list['type_desc'] = '家属';
                    }
                }elseif($v3['type'] == 2){
                    if($this->config['open_house_user_name']){
                        $child_list['type_desc'] = '租客&社员';
                    }else{
                        $child_list['type_desc'] = '租客';
                    }
                }
                $child_list['status']=$v3['status'];
                if($v3['status'] == 1){
                    $child_list['status_desc'] = '';
                    $child_list['delete_user_desc'] = '删除';
                }elseif($v3['status'] == 2){
                    $child_list['status_desc'] = '申请中';
                    $child_list['delete_user_desc'] = '删除';
                }
                $list['child_list'][] = $child_list;
            }

            //2020/10/9 start 解绑业主 提示
            //小区积分开关 （1开启 0关闭）
            $house_score_switch = D('Config')->where(array('name'=>'house_score_switch'))->getField('value');
            //小区积分开关开启则执行
            if($house_score_switch == 1) {
                $user_info = D('User')->where(['uid' => $v2['uid']])->field('score_count,house_integral')->find();
                $map['uid'] = $v2['uid'];
                $map['status'] = ['eq', 1];
                $map['parent_id'] = ['eq', 0];//查询业主
                $map['type'] = ['eq', 0];//查询业主
                $user_bind_count = D('House_village_user_bind')->where($map)->count();
                if($user_bind_count) {
                    if ($user_info['score_count'] > 0) {
                        $list['untie_prompt'] = '解绑申请通过后，您剩余的' . $user_info['score_count'] . '积分将会被清空，可提前使用';
                    } else {
                        $list['untie_prompt'] = '';
                    }
                }else{
                    $list['untie_prompt'] = '';
                }
            }else{
                $list['untie_prompt'] = '';
            }
            //2020/10/9 end 解绑业主 提示

            $my_village_list_data_list[] = $list;
        }

//       $my_village['my_village_lists'] = $my_village_lists;
        $my_village['my_village_list_data'] = $my_village_list_data_list;


        //查询我加入的小区房间的亲属或者租客 并且这个房主不是我自己本人

        //得到我是业主的所有房间号
        $my_village_room_array_id = $database_house_village_user_vacancy->get_my_village_lists($now_user['uid'] , 'pigcms_id','uid');

        $village_room_str = "";
        if(!empty($my_village_room_array_id)){
            foreach($my_village_room_array_id as $key=>$value) $village_room_str .= ",".$value['pigcms_id'];
        }

        //得到我不是业主的绑定信息
        $my_room_not_master = $database_house_village_user_bind->get_my_room_not_master($now_user['uid'] , '1,2' , substr($village_room_str,1));
        if(!empty($my_room_not_master)){
            foreach($my_room_not_master as $k=>&$v){

                $vacancy_user = D('User')->get_user($v['uid']);
                if($vacancy_user['avatar']){
                    $v['vacancy_avatar'] = replace_file_domain($vacancy_user['avatar']);
                }else{
                    $v['vacancy_avatar'] = $this->config['site_url'].$this->urlTot;
                }
                $v['unbind_status'] = $database_house_village_user_unbind->where(array('type'=>$v['type'],'village_id'=>$v['village_id'],'name'=>$v['name'] ,'phone'=>$v['phone'],'floor_id'=>$v['floor_id'],'room_id'=>$v['vacancy_id'],'uid'=>$v['uid'],'status'=>1))->getField('itemid');

                //根据信息查询小区信息 单元信息 房间信息
                $find_village_room = $database_house_village_user_vacancy->get_find_room_info($v['vacancy_id'] , "layer,room");
                $find_village_floor = $database_house_village_floor->get_unit_find($v['floor_id'] , 'floor_name,floor_layer');
                $find_village = $database_village_list->get_village_info($v['village_id'] , 'village_name,village_address');

                $my_room_not_master[$k]['single_name'] = M("House_village_single")->where(['id'=>$v['single_id']])->getField('single_name');

                $v['vacancy_layer']       =  $find_village_room['layer'];
                $v['vacancy_room']        =  $find_village_room['room'];
                $v['village_name']        =  $find_village['village_name'];
                $v['village_address']     =  $find_village['village_address'];
                $v['floor_name']          =  $find_village_floor['floor_name'];
                $v['floor_layer']         =  $find_village_floor['floor_layer'];

            }
        }
        $my_village_vacancy_data = [];
        foreach($my_room_not_master as $k4=>$v4){
            $village_vacancy_list['pigcms_id'] = $v4['pigcms_id'];
            $village_vacancy_list['village_id'] = $v4['village_id'];
            $village_vacancy_list['vacancy_id'] = $v4['vacancy_id'];
            $village_vacancy_list['uid'] = $v4['uid'];
            $village_vacancy_list['usernum'] = $v4['usernum'];
            $village_vacancy_list['name'] = $v4['name'];
            $village_vacancy_list['vacancy_avatar'] = $v4['vacancy_avatar'];
            $village_vacancy_list['phone'] = $v4['phone'];
            $village_vacancy_list['vacancy_layer']       =  $v4['vacancy_layer'];
            $village_vacancy_list['vacancy_room']        =  $v4['vacancy_room'];
            $village_vacancy_list['village_name']        =  $v4['village_name'];
            $village_vacancy_list['village_address']     =  $v4['village_address'];
            $village_vacancy_list['floor_id']          =  $v4['floor_id'];
            $village_vacancy_list['floor_name']          =  $v4['floor_name'];
            $village_vacancy_list['floor_layer']         =  $v4['floor_layer'];
            $village_vacancy_list['type']         =  $v4['type'];

//            $village_vacancy_list['room_address'] = $v4['village_name'].' '.$v4['single_name'].$v4['floor_name'].$v4['vacancy_layer'].'#'.$v4['floor_name'];
            $village_vacancy_list['room_address'] = $v4['village_name'].' '.D('House_village')->word_replce_msg(array('single_name'=>$v4['single_name'],'floor_name'=>$v4['floor_name'],'layer'=>$v4['vacancy_layer'],'room'=>$v4['vacancy_room']),$v4['village_id']);

            if($v4['type'] == 1){
                if($this->config['open_house_user_name']){
                    $village_vacancy_list['type_desc'] = '亲友';
                }else{
                    $village_vacancy_list['type_desc'] = '家属';
                }
            }elseif($v4['type'] == 2){
                if($this->config['open_house_user_name']){
                    $village_vacancy_list['type_desc'] = '租客&社员';
                }else{
                    $village_vacancy_list['type_desc'] = '租客';
                }
            }elseif($v4['type'] == 3){
                if($this->config['open_house_user_name']){
                    $village_vacancy_list['type_desc'] = '替换房主&社长';
                }else{
                    $village_vacancy_list['type_desc'] = '替换房主';
                }
            }
            $village_vacancy_list['status']         =  $v4['status'];
            $village_vacancy_list['unbind_status']         =  ($v4['unbind_status']>0)?$v4['unbind_status']:'';
            if($v4['status'] == 1){
                if($v4['unbind_status']>0){
                    $village_vacancy_list['status_desc'] = '解绑中';
                }else{
                    $village_vacancy_list['status_desc'] = '申请解绑';
                }
                $village_vacancy_list['del_status_desc'] = '';
                $village_vacancy_list['desc'] = '';
            }elseif($v4['status'] == 2){
                $village_vacancy_list['status_desc'] = '申请中';
                $village_vacancy_list['del_status_desc'] = '删除';
                $village_vacancy_list['desc'] = '';
            }elseif($v4['status'] == 0){
                $village_vacancy_list['status_desc'] = '重新加入';
                $village_vacancy_list['del_status_desc'] = '';
                $village_vacancy_list['desc'] = '加入失败';
            }
            $my_village_vacancy_data[] = $village_vacancy_list;
        }
//        $my_village['my_village_vacancy'] = $my_room_not_master;
        $my_village['my_village_vacancy_data'] = $my_village_vacancy_data;
        $this->returnCode(0, $my_village);
    }

    public function my_village_list(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $now_user = D('User')->get_user($this->_uid);

        //查询我的小区
        $my_village = [];
        $my_village['my_village_vacancy_data'] = [];
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village_floor = D('House_village_floor');
        $database_village_list = D('House_village');
        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_unbind = D('House_village_user_unbind');
        $field = 'pigcms_id,village_id,uid,usernum,name,phone,address,layer_num,room_addrss,floor_id,parent_id,add_time,memo,type,relatives_type,vacancy_id,status,reason,single_id,layer_id';
        $my_village_lists = $database_house_village_user_bind->get_my_village_lists($now_user['phone'],$field,'phone');
        foreach($my_village_lists as $k=>&$v){
            if($now_user['avatar']){
                $v['avatar'] = replace_file_domain($now_user['avatar']);
            }else{
                $v['avatar'] = $this->config['site_url'].$this->urlTot;
            }
            $v['unbind_status'] = $database_house_village_user_unbind->where(array('bind_id'=>$v['pigcms_id'], 'status' => 1))->count();

            //根据信息得到我所在房间的单元信息和小区信息
            $floor = $database_house_village_floor->get_unit_find($v['floor_id'] , 'village_id,floor_name,floor_layer,single_id');
            $village_info = $database_village_list->get_village_info($v['village_id'] , 'village_name,village_address');
            $v['village_name']        =  $village_info['village_name'];
            $v['village_address']     =  D('House_village')->get_single_floor_room($v['single_id'],$v['floor_id'],$v['layer_id'],$v['vacancy_id'],$v['village_id']);
            $v['floor_name']          =  $floor['floor_name'];
            $v['floor_layer']         =  $floor['floor_layer'];

            $v['bind_pigcms_id'] = $v['pigcms_id'];

            //获取亲属/租客
            $v['child_list'] = $database_house_village_user_bind->get_my_room_user_new($v['pigcms_id'], $field);
            foreach($v['child_list'] as $k1=>&$v1){
                $child_now_user = D('User')->get_user($v1['uid']);
                if($child_now_user['avatar']){
                    $v1['child_avatar'] = replace_file_domain($child_now_user['avatar']);
                }else{
                    $v1['child_avatar'] = $this->config['site_url'].$this->urlTot;
                }
            }
        }
        fdump($my_village_lists,'$my_village_lists');
        $my_village_list_data_list = [];
        foreach($my_village_lists as $k2=>$v2){
            $list['pigcms_id'] = $v2['pigcms_id'];
            $list['village_name'] = $v2['village_name'];
            $list['village_address'] = $v2['village_address'];
            $list['floor_layer'] = $v2['floor_layer'];
            $list['floor_name'] = $v2['floor_name'];

            $list['name'] = $v2['name'];
            $list['avatar'] = $v2['avatar'];
            $list['usernum'] = $v2['usernum'];
            $list['floor_id'] = $v2['floor_id'];
            $list['village_id'] = $v2['village_id'];
            $list['bind_pigcms_id'] = $v2['bind_pigcms_id'];
            $list['status'] = $v2['status'];
            $list['unbind_status'] = ($v2['unbind_status'] > 0)?$v2['unbind_status']:'';
            $list['type'] = $v2['type'];
            if($v2['type'] == 0){
                if($this->config['open_house_user_name']){
                    $list['type_desc'] = '房主&社长';
                }else{
                    $list['type_desc'] = '房主';
                }
            }elseif($v2['type'] == 1){
                if($this->config['open_house_user_name']){
                    $list['type_desc'] = '亲友';
                }else{
                    $list['type_desc'] = '家属';
                }
            }elseif($v2['type'] == 2){
                if($this->config['open_house_user_name']){
                    $list['type_desc'] = '租客&社员';
                }else{
                    $list['type_desc'] = '租客';
                }
            }

            $list['room_address'] = $v2['village_name'].' '.$v2['village_address'];
            if (1==$v2['type']) {
                $v2['unbind_status'] = $database_house_village_user_unbind->where(array('bind_id'=>$v2['pigcms_id'], 'status' => 1))->getField('itemid');
                if($v2['status'] == 1){
                    if($v2['unbind_status']>0){
                        $list['status_desc'] = '解绑中';
                    }else{
                        $list['status_desc'] = '申请解绑';
                    }
                    $list['del_status_desc'] = '';
                    $list['desc'] = '';
                }elseif($v2['status'] == 2){
                    $list['status_desc'] = '申请中';
                    $list['del_status_desc'] = '删除';
                    $list['desc'] = '';
                }elseif($v2['status'] == 0){
                    $list['status_desc'] = '重新加入';
                    $list['del_status_desc'] = '';
                    $list['desc'] = '加入失败';
                }
            } else {
                if($v2['status'] == 0){
                    $list['status_desc'] = '绑定失败';
                    $list['del_status_desc'] = '重新绑定';
                }elseif($v2['status'] == 2){
                    $list['status_desc'] = '申请中';
                    $list['del_status_desc'] = '删除';
                }elseif($v2['status'] == 1){
                    if($v2['unbind_status'] > 0){
                        $list['status_desc'] = '解绑中';
                    }else{
                        $list['status_desc'] = '申请解绑';
                    }
                    $list['del_status_desc'] = '';
                    $list['status'] = 3;
                }
            }

            $list['child_list'] = [];
            foreach($v2['child_list'] as $k3=>$v3){

                $child_list['uid']=$v3['uid'];
                $child_list['pigcms_id']=$v3['pigcms_id'];
                $child_list['village_id']=$v3['village_id'];
                $child_list['name']=$v3['name'];
                $child_list['child_avatar']=$v3['child_avatar'];
                $child_list['type']=$v3['type'];
                if($v3['type'] == 0){
                    if($this->config['open_house_user_name']){
                        $child_list['type_desc'] = '房主&社长';
                    }else{
                        $child_list['type_desc'] = '房主';
                    }
                }elseif($v3['type'] == 1){
                    if($this->config['open_house_user_name']){
                        $child_list['type_desc'] = '亲友';
                    }else{
                        $child_list['type_desc'] = '家属';
                    }
                }elseif($v3['type'] == 2){
                    if($this->config['open_house_user_name']){
                        $child_list['type_desc'] = '租客&社员';
                    }else{
                        $child_list['type_desc'] = '租客';
                    }
                }
                $child_list['status']=$v3['status'];
                if($v3['status'] == 1){
                    $child_list['status_desc'] = '';
                    $child_list['delete_user_desc'] = '删除';
                }elseif($v3['status'] == 2){
                    $child_list['status_desc'] = '申请中';
                    $child_list['delete_user_desc'] = '删除';
                }
                $list['child_list'][] = $child_list;
            }
            //2020/10/9 start 解绑业主 提示
            //小区积分开关 （1开启 0关闭）
            $house_score_switch = D('Config')->where(array('name'=>'house_score_switch'))->getField('value');
            //小区积分开关开启则执行
            if($house_score_switch == 1) {
                $user_info = D('User')->where(['uid' => $v2['uid']])->field('score_count,house_integral')->find();
                $map['uid'] = $v2['uid'];
                $map['status'] = ['eq', 1];
                //$map['parent_id'] = ['eq', 0];//查询业主
                $map['type'] = ['in', [0,3]];//查询业主
                $user_bind_count = D('House_village_user_bind')->where($map)->count();
                if($user_bind_count) {
                    if ($user_info['score_count'] > 0) {
                        $list['untie_prompt'] = '解绑申请通过后，您剩余的' . $user_info['score_count'] . '积分将会被清空，可提前使用';
                    } else {
                        $list['untie_prompt'] = '';
                    }
                }else{
                    $list['untie_prompt'] = '';
                }
            }else{
                $list['untie_prompt'] = '';
            }
            //2020/10/9 end 解绑业主 提示
            $my_village_list_data_list[] = $list;
        }

//       $my_village['my_village_lists'] = $my_village_lists;
        $my_village['my_village_list_data'] = $my_village_list_data_list;


        //查询我加入的小区房间的亲属或者租客 并且这个房主不是我自己本人

        //得到我是业主的所有房间号
        $my_village_room_array_id = $database_house_village_user_vacancy->get_my_village_lists($now_user['phone'] , 'pigcms_id','phone');

        $village_room_str = "";
        if(!empty($my_village_room_array_id)){
            foreach($my_village_room_array_id as $key=>$value) $village_room_str .= ",".$value['pigcms_id'];
        }

        //得到我不是业主的绑定信息
        $my_room_not_master = $database_house_village_user_bind->get_my_room_not_master($now_user['uid'] , '2' , substr($village_room_str,1));
        if(!empty($my_room_not_master)){
            foreach($my_room_not_master as $k=>&$v){
                $vacancy_user = D('User')->get_user($v['uid']);
                if($vacancy_user['avatar']){
                    $v['vacancy_avatar'] = replace_file_domain($vacancy_user['avatar']);
                }else{
                    $v['vacancy_avatar'] = $this->config['site_url'].$this->urlTot;
                }
                $v['unbind_status'] = $database_house_village_user_unbind->where(['bind_id'=>$v['pigcms_id'], 'status' => 1])->getField('itemid');

                //根据信息查询小区信息 单元信息 房间信息
                $find_village_room = $database_house_village_user_vacancy->get_find_room_info($v['vacancy_id'] , "layer,room");
                $find_village_floor = $database_house_village_floor->get_unit_find($v['floor_id'] , 'floor_name,floor_layer');
                $find_village = $database_village_list->get_village_info($v['village_id'] , 'village_name,village_address');

                $my_room_not_master[$k]['single_name'] = M("House_village_single")->where(['id'=>$v['single_id']])->getField('single_name');

                $v['vacancy_layer']       =  $find_village_room['layer'];
                $v['vacancy_room']        =  $find_village_room['room'];
                $v['village_name']        =  $find_village['village_name'];
                $v['village_address']     =  $find_village['village_address'];
                $v['floor_name']          =  $find_village_floor['floor_name'];
                $v['floor_layer']         =  $find_village_floor['floor_layer'];

            }
        }
        $my_village_vacancy_data = [];
        foreach($my_room_not_master as $k4=>$v4){
            $village_vacancy_list['pigcms_id'] = $v4['pigcms_id'];
            $village_vacancy_list['village_id'] = $v4['village_id'];
            $village_vacancy_list['vacancy_id'] = $v4['vacancy_id'];
            $village_vacancy_list['uid'] = $v4['uid'];
            $village_vacancy_list['usernum'] = $v4['usernum'];
            $village_vacancy_list['name'] = $v4['name'];
            $village_vacancy_list['vacancy_avatar'] = $v4['vacancy_avatar'];
            $village_vacancy_list['phone'] = $v4['phone'];
            $village_vacancy_list['vacancy_layer']       =  $v4['vacancy_layer'];
            $village_vacancy_list['vacancy_room']        =  $v4['vacancy_room'];
            $village_vacancy_list['village_name']        =  $v4['village_name'];
            $village_vacancy_list['village_address']     =  $v4['village_address'];
            $village_vacancy_list['floor_id']          =  $v4['floor_id'];
            $village_vacancy_list['floor_name']          =  $v4['floor_name'];
            $village_vacancy_list['floor_layer']         =  $v4['floor_layer'];
            $village_vacancy_list['type']         =  $v4['type'];

//            $village_vacancy_list['room_address'] = $v4['village_name'].' '.$v4['single_name'].$v4['floor_name'].$v4['vacancy_layer'].'#'.$v4['floor_name'];
            $village_vacancy_list['room_address'] = $v4['village_name'].' '.D('House_village')->word_replce_msg(array('single_name'=>$v4['single_name'],'floor_name'=>$v4['floor_name'],'layer'=>$v4['vacancy_layer'],'room'=>$v4['vacancy_room']),$v4['village_id']);

            if($v4['type'] == 1){
                if($this->config['open_house_user_name']){
                    $village_vacancy_list['type_desc'] = '亲友';
                }else{
                    $village_vacancy_list['type_desc'] = '家属';
                }
            }elseif($v4['type'] == 2){
                if($this->config['open_house_user_name']){
                    $village_vacancy_list['type_desc'] = '租客&社员';
                }else{
                    $village_vacancy_list['type_desc'] = '租客';
                }
            }elseif($v4['type'] == 3){
                if($this->config['open_house_user_name']){
                    $village_vacancy_list['type_desc'] = '替换房主&社长';
                }else{
                    $village_vacancy_list['type_desc'] = '替换房主';
                }
            }
            $village_vacancy_list['status']         =  $v4['status'];
            $village_vacancy_list['unbind_status']         =  ($v4['unbind_status']>0)?$v4['unbind_status']:'';
            if($v4['status'] == 1){
                if($v4['unbind_status']>0){
                    $village_vacancy_list['status_desc'] = '解绑中';
                }else{
                    $village_vacancy_list['status_desc'] = '申请解绑';
                }
                $village_vacancy_list['del_status_desc'] = '';
                $village_vacancy_list['desc'] = '';
            }elseif($v4['status'] == 2){
                $village_vacancy_list['status_desc'] = '申请中';
                $village_vacancy_list['del_status_desc'] = '删除';
                $village_vacancy_list['desc'] = '';
            }elseif($v4['status'] == 0){
                $village_vacancy_list['status_desc'] = '重新加入';
                $village_vacancy_list['del_status_desc'] = '';
                $village_vacancy_list['desc'] = '加入失败';
            }
            $my_village_vacancy_data[] = $village_vacancy_list;
        }
//        $my_village['my_village_vacancy'] = $my_room_not_master;
        $my_village['my_village_vacancy_data'] = $my_village_vacancy_data;
        if(isset($_POST['village_id'])){
            $where['uid'] = $this->_uid;
            $where['village_id'] = $_POST['village_id'];
            $where['status'] = 2;
            $res = M('House_village_user_bind')->where($where)->find();
            if ($res) {
                $info = D('House_village')->get_village_info($_POST['village_id'],'property_id,property_phone');
                $where_other =[
                    'uid' => $this->_uid,
                    'type' =>['in', [0,1,2,3,4]],
                    'status' => 1
                ];
                $other = M('House_village_user_bind')->where($where_other)->find();
                if (empty($other)) {
                    $my_village['join_members_tip'] = '您有一间房间申请入住正在审核中，可联系物业咨询进度,物业电话：'.$info['property_phone'];
                    $my_village['join_room_tip'] = '您有一间房间申请入住正在审核中，可联系物业咨询进度,物业电话：'.$info['property_phone'];
                }else {
                    $my_village['join_members_tip'] = '';
                    $my_village['join_room_tip'] = '';
                }
            }else {
                $my_village['join_members_tip'] = '';
                $my_village['join_room_tip'] = '';
            }
        }
        $this->returnCode(0, $my_village);
    }

    //确认拒绝绑定
    public function child_bind()
    {
        $pigcms_id = I('pigcms_id');
        if(empty($pigcms_id)){
            $this->returnCode('50000004');
        }
        $no_bind = I('no_bind');
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        $database_house_village_user_bind = D('House_village_user_bind');
        $now_user = $database_house_village_user_bind->get_one_by_bindId($pigcms_id);
        if(!$now_user){
            $this->returnCode('72000050');//信息暂时不存在!
        }

        if(!$no_bind) {
            if ($now_user['status'] == 1) {
                $this->error('20090194');//已通过审核
            }
        }

        // 平台用户
        $user_info = D('User')->get_user($now_user['phone'], 'phone');

        fdump_api(['单个编辑业主'.__LINE__,$_GET,$_POST,$no_bind,$this->user_session],'house/houseApi/child_bind_log',1);

        if($no_bind){
            $reason = trim(I('reason')) ? htmlspecialchars(trim(I('reason'))) : '无';
            $insert_id = $database_house_village_user_bind->where(array('pigcms_id'=>$pigcms_id))->data(array('pass_time'=>time(),'status'=>0,'reason'=>$reason))->save();

            if($now_user['type'] != 3){
                if ($now_user['status'] == 1 ) {
                    $first = '您在【'.$now_village['village_name'].'】的'.(C('config.open_house_user_name')?'亲友':'家属').'入住申请已解绑。原因：'.$reason.'\n';
                    $keyword1 = ''.(C('config.open_house_user_name')?'亲友':'家属').'入住申请';
                }else{
                    $first = '您在【'.$now_village['village_name'].'】的'.(C('config.open_house_user_name')?'亲友':'家属').'入住申请审核未通过。原因：'.$reason.'\n';
                    $keyword1 = ''.(C('config.open_house_user_name')?'亲友':'家属').'入住申请';
                }
            }else{
                $first = '您在【'.$now_village['village_name'].'】的替换房主申请审核未通过。原因：'.$reason.'\n';
                $keyword1 = '替换房主申请';
            }
        }else{
            if($now_user['type'] != 3){
                // 房屋信息
                $database_house_village_user_vacancy = D('House_village_user_vacancy');
                $vacancy_condition['pigcms_id'] = $now_user['vacancy_id'];
                $bind_info = $database_house_village_user_vacancy->where($vacancy_condition)->find();
                if($now_user['phone'] == $bind_info['phone']){
                    if ($bind_info['status']==2) {
                        if ($_GET['data_type'] == 'json' ) {
                            exit(json_encode(array('status'=>1,'msg'=>'该手机号已提交申请')));
                        }
                        $this->error('该手机号已提交申请');
                    }else{
                        if ($_GET['data_type'] == 'json' ) {
                            exit(json_encode(array('status'=>1,'msg'=>'手机号不能与业主一致')));
                        }
                        $this->error('手机号不能与业主一致');
                    }
                }
                $insert_id = $database_house_village_user_bind->where(array('pigcms_id'=>$pigcms_id))->data(array('pass_time'=>time(),'status'=>1))->save();

                $first = '您在【'.$now_village['village_name'].'】的'.(C('config.open_house_user_name')?'亲友':'家属').'入住申请审核已通过\n';
                $keyword1 = ''.(C('config.open_house_user_name')?'亲友':'家属').'入住申请';
            }else{
                // 更新原房主信息
                $user_data['uid'] = $now_user['uid'];
                $user_data['name'] = $now_user['name'];
                $user_data['phone'] = $now_user['phone'];
                $user_data['pass_time'] = time();
                $user_data['parent_id'] = 0;
                $insert_id = $database_house_village_user_bind->where(array('pigcms_id'=>$now_user['parent_id']))->data($user_data)->save();

                #要修改 房间house_village_user_vacancy 表信息
                $vacancy_data['uid'] = $now_user['uid'];
                $vacancy_data['name'] = $now_user['name'];
                $vacancy_data['phone'] = $now_user['phone'];
                $vacancy_data['status'] = 3;

                $vacancy_where['pigcms_id'] = $now_user['vacancy_id'];
                $vacancy_where['floor_id']  = $now_user['floor_id'];
                $vacancy_where['village_id'] = $now_user['village_id'];
                $database_house_village_user_vacancy = D('House_village_user_vacancy');
                $database_house_village_user_vacancy->where($vacancy_where)->data($vacancy_data)->save();

                fdump('>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($user_data,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($_SERVER,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump('houseapi--'.__FUNCTION__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($now_user,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                // 删除申请记录
                $database_house_village_user_bind->where(array('pigcms_id'=>$pigcms_id))->delete();
                fdump('line--'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($vacancy_data,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($database_house_village_user_vacancy->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);

                #禁止之前房主ID
                // $database_house_village_user_bind->where(array('pigcms_id'=>$now_user['parent_id']))->data(array('status'=>0))->save();
                #修改之前房主下面的绑定亲属/租客 替换到现在房主下面
                // $database_house_village_user_bind->where(array('parent_id'=>$now_user['parent_id']))->data(array('parent_id'=>$now_user['pigcms_id']))->save();
                $reason = '';
                $first = '您在【'.$now_village['village_name'].'】的替换房主申请审核已通过'.$reason.'\n';
                $keyword1 = '替换房主申请';
            }
        }

        //发送模板消息
        if ($user_info['openid']) {
            $href = C('config.site_url').'/wap.php?g=Wap&c=House&a=my_village_list';
            $model = new templateNews(C('config.wechat_appid'), C('config.wechat_appsecret'));
            $model->sendTempMsg('OPENTM405462911', array('href' => $href, 'wecha_id' => $user_info['openid'],'first' => $first, 'keyword1' =>  $keyword1,  'keyword2' => '已发送', 'keyword3' => date('Y-m-d H:i:s',$_SERVER['REQUEST_TIME']), 'keyword4' => $user_info['nickname'], 'remark' => '\n请点击查看详细信息！'),0,$now_village['property_id'],1);
        }

        if($insert_id){
            // 修改信息，进行同步
            D('House_village_face_door')->modify_user($insert_id);

            $this->returnCodeOk(L_('修改成功'));
        }else{
            $this->returnCodeOk(L_('修改成功'));

        }

    }

    // 删除申请记录 业主
    public function delete_audit_yezhu(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id');
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }

        //查询bind信息
        $database_house_village_user_vacancy = D('House_village_user_vacancy');

        $bind_info = $database_house_village_user_vacancy->where(array('pigcms_id'=>$pigcms_id))->find();
        if(!$bind_info){
            $this->returnCode('20090198');
        }

        if($bind_info['status'] != 2){
            $this->returnCode('20090212');
        }

        if ($bind_info['uid'] != $this->_uid) { //不是当前用户信息
            $this->returnCode('20090213');
        }
        $where = array();
        $where['pigcms_id'] = $pigcms_id;
        $data = array(
            'status' => 1, //空置
            'uid' => 0,
            'name' => '',
            'phone' => '',
        );
        $result = $database_house_village_user_vacancy->where($where)->data($data)->save();
        if($result){
            $this->returnCodeOk('删除申请成功!');
        }else{
            $this->returnCodeOk('删除申请失败!');
        }
    }

    #用户删除申请记录 房主/亲属/租客
    public function delete_audit(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id');
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }

        //查询bind信息
        $database_house_village_user_bind = D('House_village_user_bind');

        $bind_info = $database_house_village_user_bind->where(array('pigcms_id'=>$pigcms_id ))->find();
        if(!$bind_info){
            $this->returnCode('20090214');
        }

        if($bind_info['status'] != 2){
            $this->returnCode('20090212');
        }
        if ($bind_info['uid'] != $this->_uid) { //不是当前用户信息
            //查看是不是业主删除家属记录
            $user_info = $database_house_village_user_bind->where(array('vacancy_id'=>$bind_info['vacancy_id'],'type'=>0,'status'=>1,'uid'=>$this->_uid))->find();
            if (!$user_info) {
                $this->returnCode('20090213');
            }
        }

        fdump('>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($bind_info,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($_SERVER,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump('houseapi--'.__FUNCTION__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        $where = array();
        $where['pigcms_id'] = $pigcms_id;
        $result = $database_house_village_user_bind->data($where)->delete();
        fdump('line--'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);

        if ($bind_info['type'] == 0) { // 业主 更新房屋信息
            $where = array();
            $where['pigcms_id'] = $bind_info['vacancy_id'];
            $data = array(
                'status' => 1, //空置
                'uid' => 0,
                'name' => '',
                'phone' => '',
            );
            D('House_village_user_vacancy')->where($where)->data($data)->save();
        }
        if($result){
            $this->returnCodeOk('删除申请成功!');
        }else{
            $this->returnCodeOk('删除申请失败!');
        }
    }

    #删除业主下面的租客/亲属
    public function delete_bind(){
        $data_pigcms_id = I('pigcms_id');
        $data_village_id = I('village_id');
        if(!$data_pigcms_id || !$data_village_id){
            $this->returnCode('20090171');
        }
        $where['pigcms_id'] = $data_pigcms_id;
        $where['village_id'] = $data_village_id;

        $database_house_village_user_bind = D('House_village_user_bind');
        //增加记录
        $user_bind = $database_house_village_user_bind->where($where)->find();
        $data['village_id'] = $user_bind['village_id'];
        $data['vacancy_id'] = $user_bind['vacancy_id'];
        $data['floor_id'] = $user_bind['floor_id'];
        $data['uid'] = $user_bind['uid'];
        $data['name'] = $user_bind['name'];
        $data['phone'] = $user_bind['phone'];
        $data['type'] = $user_bind['type'];
        $data['check_in_time'] = $user_bind['add_time'];
        $data['user_bind_id'] = $data_pigcms_id;
        $data['add_time'] = time();
        M('house_village_user_record')->data($data)->add();
        fdump('>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($user_bind,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($_SERVER,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump('houseapi--'.__FUNCTION__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        $delete_id = $database_house_village_user_bind->where($where)->delete();
        fdump('line--'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        if($delete_id){
            $this->returnCodeOk('删除成功!');
        }else{
            $this->returnCodeOk('删除失败!');
        }
    }

    //绑定房间==>列表
    public function empty_village_room_info(){

        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_vacancy = D('House_village_user_vacancy');

        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');

        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $now_user = D('User')->get_user($this->_uid);


        $pigcms_id = I('pigcms_id');//房间id
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }
        $bind_where['pigcms_id'] = $pigcms_id;

        $arr = [];

        //查询 房间信息 单元信息 小区信息
        $find_village_room = $database_house_village_user_vacancy->get_find_room_info($pigcms_id , "pigcms_id,floor_id,village_id,layer_id,room,housesize,single_id,house_type");
        $find_village_floor = $database_house_village_floor->get_unit_find($find_village_room['floor_id'] , 'village_id,floor_name,single_id,floor_layer');

        $find_village = $database_house_village->get_village_info($find_village_room['village_id'] , 'village_name,village_address,set_id_code,property_id');
        $single = M('House_village_single')->where(array('village_id'=>$find_village_floor['village_id'],'id'=>$find_village_floor['single_id']))->find();
//        if($single){
//            $single         =  $single['single_name'];
//        }else{
//            $single         =  '';
//        }
        $single_id = intval($find_village_room['single_id'])>0 ? $find_village_room['single_id'] : $find_village_floor['single_id'];
        $floor_id = $find_village_room['floor_id'];
        $layer_id = $find_village_room['layer_id'];
        $village_id = $find_village_room['village_id'];
        $find_info = array(
            'vacancy_layer'         =>  $find_village_room['layer'],
            'vacancy_floor_id'      =>  $find_village_room['floor_id'],
            'vacancy_room'          =>  $find_village_room['room'],
            'vacancy_housesize'     =>  $find_village_room['housesize'],
            'village_name'          =>  $find_village['village_name'],
            'village_address'       =>  $find_village['village_address'],
            'set_id_code'           =>  $find_village['set_id_code'],
            'floor_name'            =>  $find_village_floor['floor_name'],
            'floor_layer'           =>  $find_village_floor['floor_layer'],
            'village_id'            =>  $find_village_floor['village_id'],
//            'house_address'         =>  $find_village_floor['floor_layer'] . $find_village_floor['floor_name'] . $find_village_room['layer'] . '#' . $find_village_room['room'],
            'house_address'         =>  D('House_village')->get_single_floor_room($single_id, $floor_id, $layer_id, $pigcms_id, $village_id),
        );
        $arr['find_info'] = $find_info;
        if($find_village_room['house_type'] != 1){
            $relatives_type_info = array(
                0 => array(
                    'relatives_type' => 1,
                    'name' => '配偶'
                ),
                1 => array(
                    'relatives_type' => 2,
                    'name' => '父母'
                ),
                2 => array(
                    'relatives_type' => 3,
                    'name' => '子女'
                ),
                3 => array(
                    'relatives_type' => 4,
                    'name' => '亲朋好友'
                ),
                4 => array(
                    'relatives_type' => 5,
                    'name' => '老板'
                ),
                5 => array(
                    'relatives_type' => 6,
                    'name' => '人事'
                ),
                6 => array(
                    'relatives_type' => 7,
                    'name' => '财务'
                ),
            );
        }else{
            $relatives_type_info = D('House_village_user_bind')->relatives_type_info;
            if (empty($relatives_type_info)) {
                $relatives_type_info = array(
                    0 => array(
                        'relatives_type' => 1,
                        'name' => '配偶'
                    ),
                    1 => array(
                        'relatives_type' => 2,
                        'name' => '父母'
                    ),
                    2 => array(
                        'relatives_type' => 3,
                        'name' => '子女'
                    ),
                    3 => array(
                        'relatives_type' => 4,
                        'name' => '亲朋好友'
                    ),
                );
            }
        }
        //$arr['relatives_type_info'] = $relatives_type_info;
        //查询有无业主
        $room_true_find = $database_house_village_user_vacancy->get_find_room_count($pigcms_id);
        if($room_true_find){
            $room_true_find['test_phone'] = substr($room_true_find['phone'],0,3).'****';
            $arr['room_true_find'] = $room_true_find; //判断是否有业主===>郭杰
            $arr['room_true_find_status'] = '1';//是有业主的

            $role_list_data = array();
            $role_list_data[0] = array(
                'type'=>1,
                'name'=>$this->config['open_house_user_name']?'亲友':'家属',
                'relatives_type_desc'=>$relatives_type_info
            );
            if($find_village_room['house_type'] != 1){
                $role_list_data[1] = array(
                    'type'=>2,
                    'name'=>$this->config['open_house_user_name']?'租客&社员':'租客/员工',
                    'relatives_type_desc'=>[],
                );
            }else{
                $role_list_data[1] = array(
                    'type'=>2,
                    'name'=>$this->config['open_house_user_name']?'租客&社员':'租客',
                    'relatives_type_desc'=>[],
                );
            }
            $role_list_data[2] = array(
                'type'=>3,
                'name'=>$this->config['open_house_user_name']?'替换房主&社长':'替换房主',
                'relatives_type_desc'=>[],
            );

            $arr['role_list'] = $role_list_data;
        }else{
            $arr['room_true_find'] = ''; //判断是否有业主===>郭杰
            $arr['room_true_find_status'] = '0';//无业主的
            $role_list_data = array();
            $role_list_data[0] = array(
                'type'=>0,
                'name'=>$this->config['open_house_user_name']?'房主&社长':'房主',
                'relatives_type_desc'=>[],
            );
            $role_list_data[1] = array(
                'type'=>1,
                'name'=>$this->config['open_house_user_name']?'亲友':'家属',
                'relatives_type_desc'=>$relatives_type_info
            );
            if($find_village_room['house_type'] != 1){
                $role_list_data[2] = array(
                    'type'=>2,
                    'name'=>$this->config['open_house_user_name']?'租客&社员':'租客/员工',
                    'relatives_type_desc'=>[],
                );
            }else{
                $role_list_data[2] = array(
                    'type'=>2,
                    'name'=>$this->config['open_house_user_name']?'租客&社员':'租客',
                    'relatives_type_desc'=>[],
                );
            }

            $arr['role_list'] = $role_list_data;
        }

        $arr['user_phone'] = $now_user['phone'];
        if(empty($arr['user_phone'])){
            $this->returnCode('10042001');
        }

        $bind_info = $database_house_village_user_vacancy->where($bind_where)->find(); // 房间信息
        $where_face['uid'] = $this->_uid;
        $where_face['status'] = array('in','0,3');
        $face_img = M('House_face_img')->where($where_face)->select();
        if(empty($face_img)){
            $bind_info['is_face_upload'] = false;
        }else{
            $bind_info['is_face_upload'] = true;
        }

        if(!$bind_info){
            $this->returnCode('20120038');
        }

        // 业主属性
        /*$attribute_list = D('House_village_user_attribute')->get_attribute($bind_info['village_id']);
        if($attribute_list){
            $arr['attribute_list'] = $attribute_list;
        }else{
            $arr['attribute_list'] = [];
        }*/
        $arr['attribute_list'] = [];
        $about_village_info = M('House_village_about_config')->where(['village_id'=>$find_village_room['village_id']])->find();
        $bind_info['face_status'] = $about_village_info['face_status'];
        $my_face_door_switch = $this->config['my_face_door_switch']?1:0;
        if ($my_face_door_switch==1) {
            // 用户端人脸入口，关闭后用户端相关人脸相关入口均会隐藏
            $bind_info['face_status'] = 3;
        }
        $arr['bind_info'] = $bind_info;
        //业主资料
        $where_data_config = array(
            'village_id'=>0,
            'property_id' => $find_village['property_id'],
            'is_display'=>1,
            'is_close'=>0
        );
        $dataList = D('House_village_data_config')->field('use_field,title, type, is_must,is_system,key')->where($where_data_config)->order('sort desc')->select();
        $arr_data = [];
        if($dataList){
            foreach($dataList as $k=>&$v){
                if($v['type'] == 2){
                    if($v['is_system'] == 1){
                        $v['use_field'] = D('House_village')->get_system_value($v['key']);
                    }else{
                        $v['use_field'] = explode(',',$v['use_field']);
                    }
                }elseif($v['type'] == 3){

                    $v['use_field'] = array();
                }else{
                    $v['use_field'] = array();
                }

                $v['value'] = '';
            }

            $arr['dataList'] = $dataList;
        }else{
            $arr['dataList'] = [];
        }
        $house_village = D('House_village')->where(array('village_id'=>$find_village_floor['village_id']))->find();


        //如果APP webview，直接处理为无须关注
        if($this->is_app_browser || $_POST['app_type'] == 'wxapp'){
            $house_village['is_set_public_num'] = 3;
        }

        if($house_village['is_set_public_num'] != 3){
            if($house_village){
                $weixin_bind = D('Weixin_bind')->where(array('mer_id' => $house_village['property_id'], 'type' => 2))->find();
            }else{
                $weixin_bind = array();
            }
            //判断物业是否有公众号
            if(!$weixin_bind){
                //增加渠道二维码以及物业二维码
                $user = D('User')->where(['uid'=>$this->_uid])->find();
                if($user['openid'] ){//有,则关注过
                    if($user['is_follow']){
                        $arr['qrcode_url'] = '';
                        $arr['qrcode_url_status'] = 3;
                    }else{


						## 加强是否关注的检测，避免对用户的干扰 start
						$access_token_array = D('Access_token_expires')->get_access_token();
						if (!$access_token_array['errcode']) {
							import('ORG.Net.Http');
							$http = new Http();
							$return = $http->curlGet('https://api.weixin.qq.com/cgi-bin/user/info?access_token=' . $access_token_array['access_token'] . '&openid=' . $user['openid'] . '&lang=zh_CN');
							$userifo = json_decode($return, true);
							if ($userifo['subscribe']) {
								D('User')->save_user($user['uid'], 'is_follow', '1');
								$house_village['is_set_public_num'] = 3;
							}
						}
						## 加强是否关注的检测，避免对用户的干扰 end


                        //未关注
                        if($house_village){
                            if($house_village['is_set_public_num'] == 1){//强制关注
                                $pay_qrcode_url= $qrcode_return = D('Recognition')->get_tmp_qrcode((2700000000 + $pigcms_id));
                                //二维码
                                if($pay_qrcode_url['error_code'] == false){
                                    $arr['qrcode_url'] = $pay_qrcode_url['ticket'];
                                }else{
                                    $arr['qrcode_url'] = $this->config['wechat_qrcode'];
                                }
                                $arr['qrcode_url_status'] = 1;
                            }elseif($house_village['is_set_public_num'] == 2){//可选关注
                                $pay_qrcode_url= $qrcode_return = D('Recognition')->get_tmp_qrcode((2700000000 + $pigcms_id));
                                //二维码
                                if($pay_qrcode_url['error_code'] == false){
                                    $arr['qrcode_url'] = $pay_qrcode_url['ticket'];
                                }else{
                                    $arr['qrcode_url'] = $this->config['wechat_qrcode'];
                                }
                                $arr['qrcode_url_status'] = 2;
                            }elseif($house_village['is_set_public_num'] == 3){//无需关注
                                $arr['qrcode_url'] = '';
                                $arr['qrcode_url_status'] = 3;
                            }
                        }
                    }
                }else{	//未关注
                    if($house_village  &&  ($house_village['is_set_public_num'] == 1 || $house_village['is_set_public_num'] == 2)){  //强制关注，可选关注
                        $pay_qrcode_url= $qrcode_return = D('Recognition')->get_tmp_qrcode((2700000000 + $pigcms_id));
                        //二维码
                        if($pay_qrcode_url['error_code'] == false){
                            $arr['qrcode_url'] = $pay_qrcode_url['ticket'];
                        }else{
                            $arr['qrcode_url'] = $this->config['wechat_qrcode'];
                        }
                        $arr['qrcode_url_status'] = $house_village['is_set_public_num']  == 1 ? 1 : 2;
                    }elseif($house_village['is_set_public_num'] == 3){ //无需关注
                        $arr['qrcode_url'] = '';
                        $arr['qrcode_url_status'] = 3;
                    }
                }
            }else{
                if($house_village){
                    $weixin_bind_user = M('Weixin_bind_user')->where(['uid'=>$this->_uid, 'property_id' => $house_village['property_id']])->find();
                    if(empty($weixin_bind_user)){
                        if ($this->is_weixin_browser) {
                            $rtn = D('Weixin_bind')->is_property_weixin($house_village['property_id'],$this->_uid);
                            if($rtn['error'] == 1001){
                                $arr['redirect_uri'] = $this->config['site_url'].$rtn['redirect_uri'];
                            }else{
                                $arr['redirect_uri'] = '';
                            }
                        } else {
                            $arr['redirect_uri'] = '';
                        }
                    }
                    if($weixin_bind_user && $weixin_bind_user['is_follow']){
                        $arr['qrcode_url'] = '';
                        $arr['qrcode_url_status'] = 3;
                    }else{
                        if($house_village  &&  ($house_village['is_set_public_num'] == 1 || $house_village['is_set_public_num'] == 2)){  //强制关注，可选关注

                            $url = urlencode($weixin_bind['qrcode_url']);
                            $arr['qrcode_url'] = D('Image')->wx_image_download($url,$house_village['property_id']);
//                            $arr['qrcode_url'] = $this->config['site_url'].'/index.php?c=Image&a=wx_image_download&url='.urlencode($weixin_bind['qrcode_url']).'&path='.$house_village['property_id'];
                            $arr['qrcode_url_status'] = $house_village['is_set_public_num']  == 1 ? 1 : 2;
                        }elseif($house_village['is_set_public_num'] == 3){ //无需关注
                            $arr['qrcode_url'] = '';
                            $arr['qrcode_url_status'] = 3;
                        }
                    }
                }
            }
        }else{
            $arr['qrcode_url'] = '';
            $arr['qrcode_url_status'] = 3;
        }

        $this->returnCode(0, $arr);
    }

    //审核失败,重新加入房间====>郭先森
    public function village_room_info_add(){
        $ExternalUserID = I('ExternalUserID','');
        $type = trim($_POST['type']);//角色身份
        $attribute = intval($_POST['attribute']);//属性
        $phone = trim($_POST['phone']); //我的手机号
        $name = trim($_POST['name']); //名称
        $chk_phone = trim($_POST['master_phone']); //获取业主的手机号
        //         资料字段开始
        $data_post = $_POST['dataList'];
        if($data_post){
            foreach($data_post as $k=>$v){
                if($v['is_must'] == 1 && empty($v['value'])){
                    $this->returnCodeError($v['title'].'为必填项！');
                }
            }
            $arr_data = [];
            foreach($data_post as $kk=>$vv){
                if($vv['value']){
                    $arr1[$vv['key']] = array(
                        'type'=>$vv['type'],
                        'is_must'=>$vv['is_must'],
                        'key'=>$vv['key'],
                        'title'=>$vv['title'],
                        'value'=>$vv['value'],

                    );
                }else{
                    $arr1[$vv['key']] = array(
                        'type'=>$vv['type'],
                        'is_must'=>$vv['is_must'],
                        'key'=>$vv['key'],
                        'title'=>$vv['title'],
                        'value'=>'',

                    );
                }

                $arr_data = $arr1;
            }
            $bind_data['authentication_field'] = serialize($arr_data);
        }else{
            $bind_data['authentication_field'] = '';
        }


//        $bind_data['authentication_field'] = serialize($data_post);
//         资料字段结束
        $pigcms_id = trim($_POST['pigcms_id']);//房间id
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }

        if(!$phone || empty($phone)){
            $this->returnCodeError('请填写手机号');
        }

        if(!$name){
            $this->returnCodeError('请填写正确的姓名');
        }
        $id_card = I('id_card');

        if(!$this->config['international_phone'] && !preg_match('/^[0-9]{11}$/',$phone)){
            $this->returnCode('20042003');
        }

        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_vacancy = D('House_village_user_vacancy');

        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');

        $bind_where['pigcms_id'] = $pigcms_id;
        $bind_where['is_del'] = 0;
        $bind_info = $database_house_village_user_vacancy->where($bind_where)->find(); // 房间信息
        //业主主动入住身份证号填写设置 2020/11/12 start
        $house_village_info = D('House_village')->get_village_info($bind_info['village_id'],'set_id_code');
        if($house_village_info['set_id_code'] == 1){//强制填写
            if(!$id_card){
                $this->returnCodeError('身份证号码不能为空');
            }
            if(is_idcard($id_card) == false){
                $this->returnCodeError('请填写正确的身份证号码');
            }
        }
        //业主主动入住身份证号填写设置 2020/11/12 end
        if(!$bind_info){
            $this->returnCode('20120038');
        }


        if ($phone) {
            $uid = D('User')->get_user_by_phone($phone);
        }

        if($uid > 0){
            $bind_data['uid'] = $uid;
            $face_status = D('House_village_about_config')->where(array('village_id'=>$bind_info['village_id']))->getField('face_status');
            $my_face_door_switch = $this->config['my_face_door_switch']?1:0;
            if ($my_face_door_switch==1) {
                // 用户端人脸入口，关闭后用户端相关人脸相关入口均会隐藏
                $face_status = 3;
            }
            if($face_status == 1){
                $where_face['uid'] = $uid;
                $where_face['status'] = array('in','0,3');
                $face_imgs = D('House_face_img')->where($where_face)->select();
                if(empty($face_imgs)){
                    $this->returnCode('20090171');
                }
            }
        }else{
            $bind_data['uid'] = 0;
        }

        /**
         * todo 同一个小区有唯一身份且存在待审核状态 不可重复申请
         */
        $where_user_room = [
            'uid' => $this->_uid,
            'village_id' => $bind_info['village_id'],
            'type' => array('in' , '0,1,2,3'),
            'status' => ['in', [1,2]]
        ];
        $bind_users = $database_house_village_user_bind->where($where_user_room)->field('pigcms_id, status')->select();
        if (count($bind_users)==1) {
            $bind_one = reset($bind_users);
            if (2 == $bind_one['status']) {
                $this->returnCode('20120053');
            }
        }

        $bind_data['housesize'] = $bind_info['housesize'] + 0;
        $bind_data['park_flag'] = $_POST['park_flag'] + 0;
        if($type == 0){
            if($phone == $bind_info['phone']){
                $this->returnCode('20090196');
            }
            if (!empty($bind_info['phone'])) {
                if ($bind_info['status'] == 2) {
                    $this->returnCode('20090220');
                } else {
                    $this->returnCode('20090221');
                }
            }
            // 手机号不能与当前房屋中待审核和审核通过的手机号一样  不分身份 同时段 一个房屋 手机号不允许重复
            $bind_condition = [];
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
            $bind_condition['type'] = ['in', [0,1,2,3]];
            $bind_condition['status'] = array('in' , [1,2]);
            $owner_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($owner_bind_info){
                $this->returnCode('20090189');
            }
            // 姓名不能与当前房屋中待审核和审核通过的姓名一样
            $bind_condition = [];
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['name'] = $name;
            $bind_condition['type'] = ['in', [0,1,2,3]];
            $bind_condition['status'] = array('in' , [1,2]);

            $family_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($family_bind_info){
                $this->returnCodeError("{$name}已绑定或已申请绑定此房间");
            }

            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();
            $bind_data1['park_flag'] = $_POST['park_flag'] + 0;
            $bind_data1['village_id'] = $bind_info['village_id'];
            $bind_data1['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data1['layer_num']  = $bind_info['layer'];
            $bind_data1['phone']  = $phone;
            $bind_data1['room_addrss']    = $bind_info['room'];
            $bind_data1['floor_id']   = $bind_info['floor_id'];
            $bind_data1['single_id']   = $bind_info['single_id'];
            $bind_data1['layer_id']   = $bind_info['layer_id'];
            $bind_data1['vacancy_id']    =  $pigcms_id;
            $bind_data1['housesize'] =  $bind_info['housesize'];
            $bind_data1['park_flag'] =  0;
            $uid = D('User')->get_user_by_phone(I('phone'));
            if($uid > 0){
                $bind_data1['uid'] = $uid;
            }else{
                $bind_data1['uid'] = 0;
            }
            $bind_data1['name'] = $name;
            $bind_data1['attribute'] = $attribute;
            $bind_data1['type'] = 0;
            $bind_data1['status'] = 2;
            $bind_data1['phone'] = $phone;
            $bind_data1['add_time'] = time();
            $bind_data1['usernum'] = rand(0,99999) . '-' . time();
            /*$info_parentid = $database_house_village_user_bind->field('pigcms_id,property_starttime,property_endtime')->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->order('`type` ASC')->find();
            if($info_parentid){
                $bind_data1['parent_id'] =  $info_parentid['pigcms_id'];
                $bind_data1['property_starttime'] =  $info_parentid['property_starttime'];
                $bind_data1['property_endtime'] =  $info_parentid['property_endtime'];
            }*/
            $bind_data1['memo'] = I('memo');
            $bind_data1['id_card'] = I('id_card');//身份证号
            $bind_data1['authentication_field'] = $bind_data['authentication_field'];
            $bind_data1['apply_time'] = time();
            if(!empty($ExternalUserID)){
                $bind_data1['ExternalUserID'] = $ExternalUserID;
            }
            // 查询下是否存在通过审核的业主（虚拟的则替换，正式的则报错提示）
            $where_virtual = [
                'vacancy_id' => $pigcms_id,
                'parent_id' => 0,
                'type' => ['in',[0,3]],
                'status' => 1
            ];
            $virtual_owner = $database_house_village_user_bind->where($where_virtual)->find();
            if ($virtual_owner && !$virtual_owner['phone'] && !$virtual_owner['uid'] && !$virtual_owner['name']) {
                // 替换就保持原有物业编号
                $bind_data1['usernum'] = $virtual_owner['usernum'];
                $insert_bind_id = $database_house_village_user_bind->where(['pigcms_id' => $virtual_owner['pigcms_id']])->data($bind_data1)->save();
                if(!$insert_bind_id){
                    fdump('用户申请业主入住绑定失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    fdump($bind_data1,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    $this->returnCodeError('提交失败');
                }
            } elseif ($virtual_owner && $type==0) {
                // 如果存在已经通过的业主 无法直接申请业主  需要去更换业主  提示报错
                fdump('用户申请业主入住绑定失败-已经存在用户>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($virtual_owner,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_data1,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                $this->returnCodeError('当前房屋已经存在业主');
            } else {
                $insert_id = $database_house_village_user_bind->data($bind_data1)->add();
            }

            $bind_data['name'] = $name;
            $bind_data['phone'] = $phone;
            $bind_data['attribute'] = $attribute;
            $bind_data['memo'] = I('memo');//备注
            $bind_data['id_card'] = I('id_card');//身份证号
            $bind_data['type'] = 0;
            $bind_data['status'] = 2;
            $bind_data['application_time'] = time();

            $insert_id = $database_house_village_user_vacancy->data($bind_data)->where($bind_where)->save();
            if($insert_id){
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$bind_where['pigcms_id'],'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                $this->returnCodeOk('提交失败');
            }
        }elseif($type == 1){//家人
            $where_bind = [
                'vacancy_id' => $pigcms_id,
                'parent_id' => 0,
                'type' => ['in',[0,3]],
                'status' => 1
            ];
            $bind_owner = $database_house_village_user_bind->where($where_bind)->find();
            if ($bind_owner && $bind_owner['phone']) {
                if(mb_substr($bind_owner['phone'],-4) != $chk_phone){
                    fdump(['line:'.__LINE__,$bind_owner['phone'], $chk_phone],'$check_phone',1);
                    $this->returnCode('20090224');
                }
            }
            if (empty($bind_owner)) {
                $where_bind['status'] = 2;
                $bind_check_owner = $database_house_village_user_bind->where($where_bind)->find();
                if ($bind_check_owner) {
                    $this->returnCodeError('房屋业主审核中');
                }
            }
            if($phone == $bind_owner['phone']){
                $this->returnCode('20090196');
            }

            // 验证 审核中或已审合通过 不分身份 同时段 一个房屋 手机号不允许重复
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
//            $bind_condition['type'] = array('in' , '1,2');
            $bind_condition['status'] = array('in' , '1,2');

            $family_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($family_bind_info){
                $this->returnCode('20090189');
            }

            //判断是否被拒绝 如果不被拒绝再提交的 应该删除之前拒绝的信息 重新添加
            $bind_condition_not['vacancy_id'] = $pigcms_id;
            $bind_condition_not['phone'] = $phone;
//            $bind_condition_not['type'] = $type;
            $bind_condition_not['status'] = 0;
            $family_bind_info_not = $database_house_village_user_bind->where($bind_condition_not)->find();
            if($family_bind_info_not){
                $database_house_village_user_bind->where($bind_condition_not)->delete();
            }

            // 单元信息
            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();

            // 新增数据
            $bind_data['village_id'] = $bind_info['village_id'];
            $bind_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data['layer_num']  = $bind_info['layer'];
            $bind_data['room_addrss']    = $bind_info['room'];
            $bind_data['floor_id']   = $bind_info['floor_id'];
            $bind_data['single_id']   = $bind_info['single_id'];
            $bind_data['layer_id']   = $bind_info['layer_id'];
            $bind_data['vacancy_id']    =  $pigcms_id;
            $bind_data['housesize'] =  $bind_info['housesize'];
            $bind_data['park_flag'] =  $bind_info['park_flag'];
            $bind_data['name'] = $name;
            $bind_data['attribute'] = $attribute;
            $bind_data['type'] = 1;
            $bind_data['status'] = 2;
            $bind_data['phone'] = $phone;
            $bind_data['add_time'] = time();
            $bind_data['usernum'] = rand(0,99999) . '-' . time();
            $bind_data['memo'] = I('memo');
            $bind_data['id_card'] = I('id_card');//身份证号
            $bind_data['apply_time'] = time();
            $bind_data['adopt_time'] = time();
            if (I('relatives_type')) {
                $bind_data['relatives_type'] = I('relatives_type');
            }


            // 查询房主
            // $user_info = $database_house_village_user_bind->where(array('vacancy_id' => $pigcms_id,'type'=>0,'usernum'=>$bind_info['usernum']))->find();
            $user_info = $database_house_village_user_bind->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->order('`type` ASC')->find();
            // var_dump($user_info);
            if ($user_info) {
                $bind_data['parent_id'] = $user_info['pigcms_id'];
            }else{
                // 生成虚拟房主
                $xuni_data = array();
                $xuni_data['village_id'] = $bind_info['village_id'];
                $xuni_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
                $xuni_data['layer_num']  = $bind_info['layer'];
                $xuni_data['room_addrss']    = $bind_info['room'];
                $xuni_data['single_id']   = $bind_info['single_id'];
                $xuni_data['floor_id']   = $bind_info['floor_id'];
                $xuni_data['layer_id']   = $bind_info['layer_id'];
                $xuni_data['vacancy_id']    =  $pigcms_id;
                $xuni_data['housesize'] =  $bind_info['housesize'];
                $xuni_data['park_flag'] =  $bind_info['park_flag'];
                $xuni_data['name'] = '';
                $xuni_data['type'] = 0;
                $xuni_data['status'] = 1;
                $xuni_data['phone'] = '';
                $xuni_data['add_time'] = time();
                $xuni_data['usernum'] = $bind_info['usernum'];
                $xuni_data['uid'] = 0;
                if(!empty($ExternalUserID)){
                    $xuni_data['ExternalUserID'] = $ExternalUserID;
                }
                $xuni_id = $database_house_village_user_bind->data($xuni_data)->add();
                $bind_data['parent_id'] = $xuni_id;
            }
            // 这里应该是房主所在house_village_user_bind表中的ID
            // $info_parentid = $database_house_village_user_bind->field('pigcms_id')->where(array('vacancy_id'=>$pigcms_id,'type'=>0,'status'=>1))->find();
            if(!empty($ExternalUserID)){
                $bind_data['ExternalUserID'] = $ExternalUserID;
            }
            $insert_id = $database_house_village_user_bind->data($bind_data)->add();
            if($insert_id){
                // 待审核状态，暂时不进行同步
//				    D('House_village_face_door')->modify_user($insert_id);
                if (intval($insert_id)>0) {
                    $change_param = [];
                    $change_param['pigcms_id'] = $insert_id;
                    D('House_village_user_vacancy')->change_user_bind_number($change_param);
                }
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_id,'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                $this->returnCodeOk('提交失败');
            }

        }elseif($type == 2){//租客
            // 已经存在业主 存在业主验证手机号后四位
            $where_bind = [
                'vacancy_id' => $pigcms_id,
                'parent_id' => 0,
                'type' => ['in',[0,3]],
                'status' => 1
            ];
            $bind_owner = $database_house_village_user_bind->where($where_bind)->find();
            if ($bind_owner && $bind_owner['phone']) {
                if(mb_substr($bind_owner['phone'],-4) != $chk_phone){
                    fdump(['line:'.__LINE__,$bind_owner['phone'], $chk_phone],'$check_phone',1);
                    $this->returnCode('20090224');
                }
            }
            if (empty($bind_owner)) {
                $where_bind['status'] = 2;
                $bind_check_owner = $database_house_village_user_bind->where($where_bind)->find();
                if ($bind_check_owner) {
                    $this->returnCodeError('房屋业主审核中');
                }
            }
            if($phone == $bind_owner['phone']){
                $this->returnCode('20090196');
            }
            // 验证 审核中或已审合通过  不分身份 同时段 一个房屋 手机号不允许重复
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
//            $bind_condition['type'] = array('in' , '1,2');
            $bind_condition['status'] = array('in' , '1,2');
            $renter_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($renter_bind_info){
                $this->returnCode('20090189');
            }

            //判断是否被拒绝 如果不被拒绝再提交的 应该删除之前拒绝的信息 重新添加
            $bind_condition_not['vacancy_id'] = $pigcms_id;
            $bind_condition_not['phone'] = $phone;
//            $bind_condition_not['type'] = 2;
            $bind_condition_not['status'] = 0;
            $renter_bind_info_not = $database_house_village_user_bind->where($bind_condition_not)->find();
            if($renter_bind_info_not){
                $database_house_village_user_bind->where($bind_condition_not)->delete();
            }

            // 单元信息
            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();

            // 新增数据
            $bind_data['village_id'] = $bind_info['village_id'];
            $bind_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data['layer_num']  = $bind_info['layer'];
            $bind_data['room_addrss']    = $bind_info['room'];
            $bind_data['floor_id']   = $bind_info['floor_id'];
            $bind_data['single_id']   = $bind_info['single_id'];
            $bind_data['layer_id']   = $bind_info['layer_id'];
            $bind_data['vacancy_id']    =  $pigcms_id;
            $bind_data['housesize'] =  $bind_info['housesize'];
            $bind_data['park_flag'] =  $bind_info['park_flag'];
            $bind_data['name'] = $name;
            $bind_data['attribute'] = $attribute;
            $bind_data['type'] = 2;
            $bind_data['status'] = 2;
            $bind_data['phone'] = $phone;
            $bind_data['add_time'] = time();
            $bind_data['usernum'] = rand(0,99999) . '-' . time();
            $bind_data['memo'] = I('memo');
            $bind_data['id_card'] = I('id_card');//身份证号
            $bind_data['apply_time'] = time();
            $bind_data['adopt_time'] = time();

            // 查询房主
            // $user_info = $database_house_village_user_bind->where(array('vacancy_id' => $pigcms_id,'type'=>0,'usernum'=>$bind_info['usernum']))->find();
            $user_info = $database_house_village_user_bind->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->order('`type` ASC')->find();
            if ($user_info) {
                $bind_data['parent_id'] = $user_info['pigcms_id'];
            }else{
                // 生成虚拟房主
                $xuni_data = array();
                $xuni_data['village_id'] = $bind_info['village_id'];
                $xuni_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
                $xuni_data['layer_num']  = $bind_info['layer'];
                $xuni_data['room_addrss']    = $bind_info['room'];
                $xuni_data['floor_id']   = $bind_info['floor_id'];
                $xuni_data['single_id']   = $bind_info['single_id'];
                $xuni_data['layer_id']   = $bind_info['layer_id'];
                $xuni_data['vacancy_id']    =  $pigcms_id;
                $xuni_data['housesize'] =  $bind_info['housesize'];
                $xuni_data['park_flag'] =  $bind_info['park_flag'];
                $xuni_data['name'] = '';
                $xuni_data['type'] = 0;
                $xuni_data['status'] = 1;
                $xuni_data['phone'] = '';
                $xuni_data['add_time'] = time();
                $xuni_data['usernum'] = $bind_info['usernum'];
                $xuni_data['memo'] = I('memo');
                $xuni_data['uid'] = 0;
                if(!empty($ExternalUserID)){
                    $xuni_data['ExternalUserID'] = $ExternalUserID;
                }
                $xuni_id = $database_house_village_user_bind->data($xuni_data)->add();
                $bind_data['parent_id'] = $xuni_id;
            }


            // 这里应该是房主所在house_village_user_bind表中的ID
            // $info_parentid = $database_house_village_user_bind->field('pigcms_id')->where(array('vacancy_id'=>$pigcms_id,'type'=>0,'status'=>1))->find();
            // $bind_data['parent_id'] = $info_parentid['pigcms_id'];
            if(!empty($ExternalUserID)){
                $bind_data['ExternalUserID'] = $ExternalUserID;
            }
            $insert_id = $database_house_village_user_bind->data($bind_data)->add();
            if($insert_id){
                // 待审核状态，暂时不进行同步
//				    D('House_village_face_door')->modify_user($insert_id);
                if (intval($insert_id)>0) {
                    $change_param = [];
                    $change_param['pigcms_id'] = $insert_id;
                    D('House_village_user_vacancy')->change_user_bind_number($change_param);
                }
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_id,'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                $this->returnCodeOk('提交失败');
            }

        }elseif($type == 3){//替换业主
            if($phone == $bind_info['phone']){
                $this->returnCode('20090196');
            }
            // 验证 审核中或已审合通过  不分身份 同时段 一个房屋 手机号不允许重复
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
//            $bind_condition['type'] = array('in' , [1,2]);
            $bind_condition['status'] = array('in' , [1,2]);

            $family_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($family_bind_info){
                $this->returnCode('20090189');
            }

            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();
            $bind_data1['park_flag'] = $_POST['park_flag'] + 0;
            $bind_data1['village_id'] = $bind_info['village_id'];
            $bind_data1['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data1['layer_num']  = $bind_info['layer'];
            $bind_data1['phone']  = $phone;
            $bind_data1['room_addrss']    = $bind_info['room'];
            $bind_data1['floor_id']   = $bind_info['floor_id'];
            $bind_data1['single_id']   = $bind_info['single_id'];
            $bind_data1['layer_id']   = $bind_info['layer_id'];
            $bind_data1['vacancy_id']    =  $pigcms_id;
            $bind_data1['housesize'] =  $bind_info['housesize'];
            $bind_data1['park_flag'] =  0;
            $bind_data1['authentication_field'] = $bind_data['authentication_field'];
            $uid = D('User')->get_user_by_phone(I('phone'));
            if($uid > 0){
                $bind_data1['uid'] = $uid;
            }else{
                $bind_data1['uid'] = 0;
            }
            $bind_data1['name'] = $name;
            $bind_data1['attribute'] = $attribute;
            $bind_data1['type'] = $type;
            $bind_data1['status'] = 2;
            $bind_data1['phone'] = $phone;
            $bind_data1['add_time'] = time();
            $bind_data1['apply_time'] = time();
            // 避免和虚拟业主或者禁止状态业主 重复物业编号导致无法添加上
            $bind_data1['usernum'] = $bind_info['usernum'] .'-apply-'.time();
            /*$info_parentid = $database_house_village_user_bind->field('pigcms_id,property_starttime,property_endtime')->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->order('`type` ASC')->find();
            if($info_parentid){
                $bind_data1['parent_id'] =  $info_parentid['pigcms_id'];
                $bind_data1['property_starttime'] =  $info_parentid['property_starttime'];
                $bind_data1['property_endtime'] =  $info_parentid['property_endtime'];
            }*/
            $bind_data1['memo'] = I('memo');
            $bind_data1['id_card'] = $id_card ? $id_card : '';//身份证号
            // 查询下是否存在通过审核的业主（虚拟的则替换，正式的则报错提示）
            $where_virtual = [
                'vacancy_id' => $pigcms_id,
                'parent_id' => 0,
                'type' => ['in',[0,3]],
                'status' => 1
            ];
            $virtual_owner = $database_house_village_user_bind->where($where_virtual)->order('type desc')->find();
            if ($virtual_owner && !$virtual_owner['phone'] && !$virtual_owner['uid'] && !$virtual_owner['name']) {
                // 替换就保持原有物业编号
                $bind_data1['usernum'] = $virtual_owner['usernum'];
                if(!empty($ExternalUserID)){
                    $bind_data1['ExternalUserID'] = $ExternalUserID;
                }
                $insert_bind_id = $database_house_village_user_bind->where(['pigcms_id' => $virtual_owner['pigcms_id']])->data($bind_data1)->save();
                if(!$insert_bind_id){
                    fdump('用户申请业主入住绑定失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    fdump($bind_data1,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    $this->returnCodeError('提交失败');
                }
            } elseif ($virtual_owner && $type==0) {
                // 如果存在已经通过的业主 无法直接申请业主  需要去更换业主  提示报错
                fdump('用户申请业主入住绑定失败-已经存在用户>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_data1,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                $this->returnCodeError('当前房屋已经存在业主');
            } else {
                $insert_bind_id = $database_house_village_user_bind->data($bind_data1)->add();
                if(!$insert_bind_id){
                    fdump('用户申请业主入住绑定失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    fdump($bind_data1,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                    if (intval($insert_bind_id)>0) {
                        $change_param = [];
                        $change_param['pigcms_id'] = $insert_bind_id;
                        D('House_village_user_vacancy')->change_user_bind_number($change_param);
                    }
                    $this->returnCodeError('提交失败');
                } else {
                    //todo 用户同步写入属性表记录
                    invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_bind_id,'field'=>$bind_data1['authentication_field']]);
                    $this->returnCodeOk(L_('提交审核成功'));
                }
            }
            // 存在的是虚拟业主 直接替换
            $bind_data['name'] = $name;
            $bind_data['phone'] = $phone;
            $bind_data['attribute'] = $attribute;
            $bind_data['memo'] = I('memo');//备注
            $bind_data['id_card'] = $id_card;//身份证号
            $bind_data['type'] = $type;
            $bind_data['status'] = 2;
            $bind_data['application_time'] = time();

            $insert_id = $database_house_village_user_vacancy->data($bind_data)->where($bind_where)->save();
            if($insert_id){
                /*if($_POST['face_img_id']){
                    foreach ($_POST['face_img_id'] as $v){
                        M('House_face_img')->where(['id'=>$v])->save(['uid'=>$uid]);
                    }
                }*/
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$bind_where['pigcms_id'],'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                fdump('用户申请业主入住房屋信息同步更改失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_where,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_data,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($database_house_village_user_vacancy->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                $this->returnCodeError('提交失败');
            }
        }elseif($type == 1){//家人
            $where_bind = [
                'vacancy_id' => $pigcms_id,
                'parent_id' => 0,
                'type' => ['in',[0,3]],
                'status' => 1
            ];
            $bind_owner = $database_house_village_user_bind->where($where_bind)->find();
            if ($bind_owner && $bind_owner['phone']) {
                if(mb_substr($bind_owner['phone'],-4) != $chk_phone){
                    fdump(['line:'.__LINE__,$bind_owner['phone'], $chk_phone],'$check_phone',1);
                    $this->returnCode('20090224');
                }
            }
            if (empty($bind_owner)) {
                $where_bind['status'] = 2;
                $bind_check_owner = $database_house_village_user_bind->where($where_bind)->find();
                if ($bind_check_owner) {
                    $this->returnCodeError('房屋业主审核中');
                }
            }
            if($phone == $bind_owner['phone']){
                $this->returnCode('20090196');
            }

            // 验证 审核中或已审合通过
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
            $bind_condition['type'] = array('in' , '1,2');
            $bind_condition['status'] = array('in' , '1,2');

            $family_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($family_bind_info){
                $this->returnCode('20090189');
            }

            //判断是否被拒绝 如果不被拒绝再提交的 应该删除之前拒绝的信息 重新添加
            $bind_condition_not['vacancy_id'] = $pigcms_id;
            $bind_condition_not['phone'] = $phone;
            $bind_condition_not['type'] = $type;
            $bind_condition_not['status'] = 0;
            $family_bind_info_not = $database_house_village_user_bind->where($bind_condition_not)->find();
            if($family_bind_info_not){
                fdump('>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($_SERVER,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump('houseapi--'.__FUNCTION__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                $user_del_info = $database_house_village_user_bind->where($bind_condition_not)->select();
                fdump($user_del_info,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                $database_house_village_user_bind->where($bind_condition_not)->delete();
                fdump('line--'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            }

            // 单元信息
            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();

            // 新增数据
            $bind_data['village_id'] = $bind_info['village_id'];
            $bind_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data['layer_num']  = $bind_info['layer'];
            $bind_data['room_addrss']    = $bind_info['room'];
            $bind_data['floor_id']   = $bind_info['floor_id'];
            $bind_data['single_id']   = $bind_info['single_id'];
            $bind_data['layer_id']   = $bind_info['layer_id'];
            $bind_data['vacancy_id']    =  $pigcms_id;
            $bind_data['housesize'] =  $bind_info['housesize'];
            $bind_data['park_flag'] =  $bind_info['park_flag'];
            $bind_data['name'] = $name;
            $bind_data['attribute'] = $attribute;
            $bind_data['type'] = 1;
            $bind_data['status'] = 2;
            $bind_data['phone'] = $phone;
            $bind_data['add_time'] = time();
            $bind_data['usernum'] = rand(0,99999) . '-' . time();
            $bind_data['memo'] = I('memo');
            $bind_data['id_card'] = $id_card;//身份证号
            $bind_data['apply_time'] = time();
            $bind_data['adopt_time'] = time();
            if (I('relatives_type')) {
                $bind_data['relatives_type'] = I('relatives_type');
            }


            // 查询房主
            // $user_info = $database_house_village_user_bind->where(array('vacancy_id' => $pigcms_id,'type'=>0,'usernum'=>$bind_info['usernum']))->find();
            $user_info = $database_house_village_user_bind->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->order('`type` ASC')->find();
            // var_dump($user_info);
            if ($user_info) {
                $bind_data['parent_id'] = $user_info['pigcms_id'];
            }else{
                // 生成虚拟房主
                $xuni_data = array();
                $xuni_data['village_id'] = $bind_info['village_id'];
                $xuni_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
                $xuni_data['layer_num']  = $bind_info['layer'];
                $xuni_data['room_addrss']    = $bind_info['room'];
                $xuni_data['floor_id']   = $bind_info['floor_id'];
                $xuni_data['layer_id']   = $bind_info['layer_id'];
                $xuni_data['single_id']   = $bind_info['single_id'];
                $xuni_data['vacancy_id']    =  $pigcms_id;
                $xuni_data['housesize'] =  $bind_info['housesize'];
                $xuni_data['park_flag'] =  $bind_info['park_flag'];
                $xuni_data['name'] = '';
                $xuni_data['type'] = 0;
                $xuni_data['status'] = 1;
                $xuni_data['phone'] = '';
                $xuni_data['add_time'] = time();
                $xuni_data['usernum'] = $bind_info['usernum'];
                $xuni_data['uid'] = 0;
                if(!empty($ExternalUserID)){
                    $xuni_data['ExternalUserID'] = $ExternalUserID;
                }
                $xuni_id = $database_house_village_user_bind->data($xuni_data)->add();
                $bind_data['parent_id'] = $xuni_id;
            }
            // 这里应该是房主所在house_village_user_bind表中的ID
            // $info_parentid = $database_house_village_user_bind->field('pigcms_id')->where(array('vacancy_id'=>$pigcms_id,'type'=>0,'status'=>1))->find();

            if(!empty($ExternalUserID)){
                $bind_data['ExternalUserID'] = $ExternalUserID;
            }
            $insert_id = $database_house_village_user_bind->data($bind_data)->add();
            if($insert_id){
                // 待审核状态，暂时不进行同步
//				    D('House_village_face_door')->modify_user($insert_id);
                if($_POST['face_img_id']){
                    foreach ($_POST['face_img_id'] as $v){
                        M('House_face_img')->where(['id'=>$v])->save(['uid'=>$uid]);
                    }
                }
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_id,'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                fdump('用户申请家属入住绑定失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_data,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                $this->returnCodeOk('提交失败');
            }

        }elseif($type == 2){//租客
            // 已经存在业主 存在业主验证手机号后四位
            $where_bind = [
                'vacancy_id' => $pigcms_id,
                'parent_id' => 0,
                'type' => ['in',[0,3]],
                'status' => 1
            ];
            $bind_owner = $database_house_village_user_bind->where($where_bind)->find();
            if ($bind_owner && $bind_owner['phone']) {
                if(mb_substr($bind_owner['phone'],-4) != $chk_phone){
                    fdump(['line:'.__LINE__,$bind_owner['phone'], $chk_phone],'$check_phone',1);
                    $this->returnCode('20090224');
                }
            }
            if (empty($bind_owner)) {
                $where_bind['status'] = 2;
                $bind_check_owner = $database_house_village_user_bind->where($where_bind)->find();
                if ($bind_check_owner) {
                    $this->returnCodeError('房屋业主审核中');
                }
            }
            if($phone == $bind_owner['phone']){
                $this->returnCode('20090196');
            }

            // 验证 审核中或已审合通过
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
            $bind_condition['type'] = array('in' , '1,2');
            $bind_condition['status'] = array('in' , '1,2');
            $renter_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($renter_bind_info){
                $this->returnCode('20090189');
            }

            //判断是否被拒绝 如果不被拒绝再提交的 应该删除之前拒绝的信息 重新添加
            $bind_condition_not['vacancy_id'] = $pigcms_id;
            $bind_condition_not['phone'] = $phone;
            $bind_condition_not['type'] = 2;
            $bind_condition_not['status'] = 0;
            $renter_bind_info_not = $database_house_village_user_bind->where($bind_condition_not)->find();
            if($renter_bind_info_not){
                fdump('>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($_SERVER,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump('houseapi--'.__FUNCTION__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                $user_del_info = $database_house_village_user_bind->where($bind_condition_not)->select();
                fdump($user_del_info,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                $database_house_village_user_bind->where($bind_condition_not)->delete();
                fdump('line--'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
                fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            }

            // 单元信息
            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();

            // 新增数据
            $bind_data['village_id'] = $bind_info['village_id'];
            $bind_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data['layer_num']  = $bind_info['layer'];
            $bind_data['room_addrss']    = $bind_info['room'];
            $bind_data['floor_id']   = $bind_info['floor_id'];
            $bind_data['single_id']   = $bind_info['single_id'];
            $bind_data['layer_id']   = $bind_info['layer_id'];
            $bind_data['vacancy_id']    =  $pigcms_id;
            $bind_data['housesize'] =  $bind_info['housesize'];
            $bind_data['park_flag'] =  $bind_info['park_flag'];
            $bind_data['name'] = $name;
            $bind_data['attribute'] = $attribute;
            $bind_data['type'] = 2;
            $bind_data['status'] = 2;
            $bind_data['phone'] = $phone;
            $bind_data['add_time'] = time();
            $bind_data['usernum'] = rand(0,99999) . '-' . time();
            $bind_data['memo'] = I('memo');
            $bind_data['id_card'] = $id_card;//身份证号

            // 查询房主
            // $user_info = $database_house_village_user_bind->where(array('vacancy_id' => $pigcms_id,'type'=>0,'usernum'=>$bind_info['usernum']))->find();
            $user_info = $database_house_village_user_bind->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->order('`type` ASC')->find();
            if ($user_info) {
                $bind_data['parent_id'] = $user_info['pigcms_id'];
            }else{
                // 生成虚拟房主
                $xuni_data = array();
                $xuni_data['village_id'] = $bind_info['village_id'];
                $xuni_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
                $xuni_data['layer_num']  = $bind_info['layer'];
                $xuni_data['room_addrss']    = $bind_info['room'];
                $xuni_data['floor_id']   = $bind_info['floor_id'];
                $xuni_data['single_id']   = $bind_info['single_id'];
                $xuni_data['layer_id']   = $bind_info['layer_id'];
                $xuni_data['vacancy_id']    =  $pigcms_id;
                $xuni_data['housesize'] =  $bind_info['housesize'];
                $xuni_data['park_flag'] =  $bind_info['park_flag'];
                $xuni_data['name'] = '';
                $xuni_data['type'] = 0;
                $xuni_data['status'] = 1;
                $xuni_data['phone'] = '';
                $xuni_data['add_time'] = time();
                $xuni_data['usernum'] = $bind_info['usernum'];
                $xuni_data['memo'] = I('memo');
                $xuni_data['id_card'] = $id_card;//身份证号
                $xuni_data['uid'] = 0;
                if(!empty($ExternalUserID)){
                    $xuni_data['ExternalUserID'] = $ExternalUserID;
                }
                $xuni_id = $database_house_village_user_bind->data($xuni_data)->add();
                $bind_data['parent_id'] = $xuni_id;
            }

            //$bind_data = $bind_info;
            //unset($bind_data['pigcms_id']);
            $uid = D('User')->get_user_by_phone(I('phone'));
            if($uid > 0){
                $bind_data['uid'] = $uid;
            }else{
                $bind_data['uid'] = 0;
            }

            $bind_data['name'] = $name;
            $bind_data['attribute'] = $attribute;
            $bind_data['type'] = 3;
            $bind_data['status'] = 2;
            $bind_data['phone'] = $phone;
            $bind_data['add_time'] = time();
            $bind_data['usernum'] = rand(0,99999) . '-' . time();
            // $info_parentid = $database_house_village_user_bind->field('pigcms_id,property_starttime,property_endtime')->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->find();
            $info_parentid = $database_house_village_user_bind->field('pigcms_id,property_starttime,property_endtime,parent_id')->where(array('vacancy_id'=>$pigcms_id,'type'=>['in', [0,3]],'status'=>1))->order('`type` ASC')->find();
            if(!empty($ExternalUserID)){
                $bind_data['ExternalUserID'] = $ExternalUserID;
            }
            $insert_id = $database_house_village_user_bind->data($bind_data)->add();
            if($insert_id){
                // 待审核状态，暂时不进行同步
//				    D('House_village_face_door')->modify_user($insert_id);
                /*if($_POST['face_img_id']){
                    foreach ($_POST['face_img_id'] as $v){
                        M('House_face_img')->where(['id'=>$v])->save(['uid'=>$uid]);
                    }
                }*/
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_id,'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                fdump('用户申请租客入住绑定失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_data,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                $this->returnCodeOk('提交失败');
            }

        }elseif($type == 3){//替换业主
            if($phone == $bind_info['phone']){
                $this->returnCode('20090196');
            }
            $bind_condition['vacancy_id'] = $pigcms_id;
            $bind_condition['phone'] = $phone;
            $bind_condition['type'] = 3;
            $bind_condition['status'] = array('in' , '1,2');
            $owner_bind_info = $database_house_village_user_bind->where($bind_condition)->find();
            if($owner_bind_info){
                $this->returnCode('20090189');
            }

            $floor_condition['floor_id'] =  $bind_info['floor_id'];
            $floor_info = $database_house_village_floor->where($floor_condition)->find();

            $bind_data['village_id'] = $bind_info['village_id'];
            $bind_data['address']    = $floor_info['floor_layer'] . $floor_info['floor_name'] . $bind_info['layer'] . '#' . $bind_info['room'];
            $bind_data['layer_num']  = $bind_info['layer'];
            $bind_data['room_addrss']    = $bind_info['room'];
            $bind_data['floor_id']   = $bind_info['floor_id'];
            $bind_data['single_id']   = $bind_info['single_id'];
            $bind_data['layer_id']   = $bind_info['layer_id'];
            $bind_data['vacancy_id']    =  $pigcms_id;
            $bind_data['housesize'] =  $bind_info['housesize'];
            $bind_data['park_flag'] =  $bind_info['park_flag'];


            //$bind_data = $bind_info;
            //unset($bind_data['pigcms_id']);
            $uid = D('User')->get_user_by_phone(I('phone'));
            if($uid > 0){
                $bind_data['uid'] = $uid;
            }else{
                $bind_data['uid'] = 0;
            }

            $bind_data['name'] = $name;
            $bind_data['attribute'] = $attribute;
            $bind_data['type'] = 3;
            $bind_data['status'] = 2;
            $bind_data['phone'] = $phone;
            $bind_data['add_time'] = time();
            $bind_data['usernum'] = rand(0,99999) . '-' . time();
            // $info_parentid = $database_house_village_user_bind->field('pigcms_id,property_starttime,property_endtime')->where(array('vacancy_id'=>$pigcms_id,'type'=>array("in","0,3"),'status'=>1))->find();
            $info_parentid = $database_house_village_user_bind->field('pigcms_id,property_starttime,property_endtime,parent_id')->where(array('vacancy_id'=>$pigcms_id,'type'=>['in', [0,3]],'status'=>1))->order('`type` ASC')->find();

            $bind_data['parent_id'] =  $info_parentid['pigcms_id'];
            $bind_data['property_starttime'] =  $info_parentid['property_starttime'] ? $info_parentid['property_starttime'] : '';
            $bind_data['property_endtime'] =  $info_parentid['property_endtime'] ? $info_parentid['property_endtime'] : '';
            $bind_data['memo'] = I('memo');
            $bind_data['id_card'] = $id_card;//身份证号
            if(!empty($ExternalUserID)){
                $bind_data['ExternalUserID'] = $ExternalUserID;
            }
            $insert_id = $database_house_village_user_bind->data($bind_data)->add();

            //$insert_id = $database_house_village_user_bind->data($bind_data)->where($bind_where)->save();
            if($insert_id){
                // 待审核状态，暂时不进行同步
//				    D('House_village_face_door')->modify_user($insert_id);
                //todo 用户同步写入属性表记录
                invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_id,'field'=>$bind_data['authentication_field']]);
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                fdump('用户申请业主入住绑定失败>>'.__LINE__,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($bind_data,'api/log/'.date('Ymd').'/user/check_apply_log',true);
                fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/user/check_apply_log',true);
                $this->returnCodeOk('提交失败');
            }

        }else{

        }

    }

    //提交后获取二维码
    public function get_qrcode()
    {
        $phone = I('phone','');
        if(empty($phone)){
            $this->returnCode('10042001');
        }
        $village_id = I('village_id');
        if(empty($village_id)){
            $this->returnCode('20090005');
        }
        $pigcms_id = I('pigcms_id');
        $user = D('User')->where(array('phone'=>$phone))->find();
        if($user['openid']){
            $arr['qrcode_url'] = '';
        }else{
            $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();
            if($house_village){

                $weixin_bind = D('Weixin_bind')->where(array('mer_id' => $house_village['property_id'], 'type' => 2))->find();
                if($weixin_bind){
                    $url = urlencode($weixin_bind['qrcode_url']);
                    $arr['qrcode_url'] = D('Image')->wx_image_download($url,$house_village['property_id']);
//                    $arr['qrcode_url'] = $this->config['site_url'].'/index.php?c=Image&a=wx_image_download&url='.urlencode($weixin_bind['qrcode_url']).'&path='.$house_village['property_id'];
                }else{
//                    $pay_qrcode_url = $this->config['site_url'] . '/index.php?c=Recognition&a=get_tmp_qrcode&qrcode_id=' . (62000000000000 + $pigcms_id);
                    $pay_qrcode_url= $qrcode_return = D('Recognition')->get_tmp_qrcode((2700000000 + $pigcms_id));
                    //二维码
                    if($pay_qrcode_url['error_code'] == false){
                        $arr['qrcode_url'] = $pay_qrcode_url['ticket'];
                    }else{
                        $arr['qrcode_url'] = $this->config['wechat_qrcode'];
                    }

                }
            }
        }
        $this->returnCode(0, $arr);
    }

    #用户解除绑定 房主/亲属/租客
    public function user_unbind(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $pigcms_id = I('pigcms_id');
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }
        $note      = trim(I('note'));
        if(empty($note)){
            $this->returnCode('20090215');
        }

        $data['bind_id'] = $pigcms_id;
        $data['note'] = $note;
        $data['addtime'] = $data['edittime'] = time();
        $data['uid'] = $this->_uid;

        //查询bind信息
        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_unbind = D('House_village_user_unbind');

        $bind_info = $database_house_village_user_bind->where(array('pigcms_id'=>$pigcms_id , 'uid'=>$data['uid']))->find();
        if($bind_info){

            $unbind_status = $database_house_village_user_unbind->where(array('type'=>$bind_info['type'],'village_id'=>$bind_info['village_id'],'name'=>$bind_info['name'] ,'phone'=>$bind_info['phone'],'floor_id'=>$bind_info['floor_id'],'room_id'=>$bind_info['vacancy_id'],'uid'=>$data['uid'],'status'=>1))->count();
            if($unbind_status > 0){
                $this->returnCode('20090216');
            }

            $data['name'] = $bind_info['name'];
            $data['phone'] = $bind_info['phone'];
            $data['type'] = $bind_info['type'];
            $data['room_id'] = $bind_info['vacancy_id'];
            $data['village_id'] = $bind_info['village_id'];
            $data['floor_id'] = $bind_info['floor_id'];
            $data['status'] = 1;

            $result = $database_house_village_user_unbind->data($data)->add();
            if($result){
                $this->returnCodeOk('提交申请解绑成功!');
            }else{
                $this->returnCodeError('提交申请解绑失败!');
            }
        }else{
            $this->returnCode('20090171');
        }
    }


    //搜索显示小区列表
    public function empty_village_list(){

        $village_name = I('village_name');
        $page = I('page',1);
        if(!empty($village_name)){
            $village_where['village_name'] = array('like' , '%'.$village_name.'%');
        }
        $wxapp_own_village_id = I('wxapp_own_village_id',0);
        if($wxapp_own_village_id){
            $village_lists = M('House_village')->where(['property_id'=>$wxapp_own_village_id,'status'=>1])->field('village_id')->select();
            if($village_lists){
                $village_id = '';
                foreach ($village_lists as $v){
                    $village_id .= $v['village_id'].',';
                }
                $village_id = rtrim($village_id,',');
                $village_where['village_id'] = array('in',$village_id);
            }
        }
        $database_house_village = D('House_village');
        $village_where['status'] = 1;
        $village_list = $database_house_village->where($village_where)->page($page,20)->select();
        $arr = [];
        $dataList = [];
        $arr['totalPage'] = 0;
        $arr['village_count'] = 0;
        if($village_list){
            foreach($village_list as $k=>$v){
                $list['village_id'] = $v['village_id'];
                $list['village_name'] = $v['village_name'];
                $list['village_address'] = $v['village_address'];
                $list['village_logo'] = $v['village_logo'] ? file_domain().$v['village_logo'] : C('config.site_url').'/static/images/wap_house/village_logo.png';
                $dataList[] = $list;
            }
            $count = $database_house_village->where($village_where)->count();
            $arr['totalPage'] = ceil($count/20);
            $arr['village_count'] = count($village_list);
        }

        $arr['village_list'] = $dataList;
        $this->returnCode(0, $arr);

    }

    public function village_single_list()
    {
        $village_id = I('village_id');
        if(empty($village_id)){
            $this->returnCode('20090005');
        }

        $arr = [];
        //查询小区信息
        $database_House_village = D('House_village');
        $village_info = $database_House_village->get_village_info($village_id);
        $arr['village_id'] = $village_info['village_id'];
        $arr['village_name'] = $village_info['village_name'];
        $arr['village_address'] = $village_info['village_address'];
        $arr['village_logo'] = $village_info['village_logo'] ? file_domain().$village_info['village_logo'] : C('config.site_url').'/static/images/wap_house/village_logo.png';

        //查询小区楼栋信息
        $condition['village_id'] = $village_id;
        $condition['status'] = 1;



        $unit_list = M('House_village_single')->where($condition)->order('sort desc, id asc')->select();
        $dataList = [];
        foreach($unit_list as $k=>$v){
            $list['village_id'] = $v['village_id'];
            if(preg_match('/[\x7f-\xff]/', $v['single_name'])) {
                $list['single_name'] = $v['single_name'];
            }else{
                $list['single_name'] = $v['single_name'].'号楼';
            }
            $list['single_id'] = $v['id'];
            $dataList[] = $list;
        }
        $count = M('House_village_single')->where($condition)->count();
        $arr['totalPage'] = ceil($count/20);
        $arr['single_list'] = $dataList;
        $this->returnCode(0, $arr);


    }

    //根据小区 查询单元
    public function village_unit_list(){

        $village_id = I('village_id');
        if(empty($village_id)){
            $this->returnCode('20090005');
        }

        $single_id = I('single_id');
        if(empty($single_id)){
            $this->returnCodeError('楼栋号不存在');
        }
        $arr = [];
        $database_House_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        //查询小区信息
        $village_info = $database_House_village->get_village_info($village_id);
        $arr['village_id'] = $village_info['village_id'];
        $arr['village_name'] = $village_info['village_name'];
        $arr['village_address'] = $village_info['village_address'];
        $arr['village_logo'] = $village_info['village_logo'] ? file_domain().$village_info['village_logo'] : C('config.site_url').'/static/images/wap_house/village_logo.png';

        //查询小区单元信息
        $condition['village_id'] = $village_id;
        $condition['status'] = 1;
        $condition['single_id'] = $single_id;

        $count = $database_house_village_floor->where($condition)->count();
        $arr['totalPage'] = ceil($count/20);

        $unit_list = $database_house_village_floor->where($condition)->order('sort desc, floor_id asc')->select();
        $dataList = [];
        foreach($unit_list as $k=>$v){
            $list['village_id'] = $v['village_id'];
            $list['floor_id'] = $v['floor_id'];
            if(preg_match('/[\x7f-\xff]/', $v['floor_name'])) {
                $list['floor_name'] = $v['floor_name'];
            }else{
                $list['floor_name'] = $v['floor_name'].'单元';
            }
            $list['floor_layer'] = $v['floor_layer'];
            $dataList[] = $list;
        }
        $count = $database_house_village_floor->where($condition)->count();
        $arr['totalPage'] = ceil($count/20);
        $arr['unit_list'] = $dataList;
        $this->returnCode(0, $arr);
    }


    //根据小区 查询单元
    public function village_unit_meter_read_list(){

        $village_id = I('village_id');
        if(empty($village_id)){
            $this->returnCode('20090005');
        }
        $page = I('page',1);
        $arr = [];
        $database_House_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        //查询小区信息
        $village_info = $database_House_village->get_village_info($village_id);
        $arr['village_id'] = $village_info['village_id'];
        $arr['village_name'] = $village_info['village_name'];
        $arr['village_address'] = $village_info['village_address'];
        $arr['village_logo'] = $village_info['village_logo'] ? file_domain().$village_info['village_logo'] : C('config.site_url').'/static/images/wap_house/village_logo.png';

        //查询小区单元信息
        $condition['village_id'] = $village_id;
        $condition['status'] = 1;

        $count = $database_house_village_floor->where($condition)->count();
        $arr['totalPage'] = ceil($count/20);

        $unit_list = $database_house_village_floor->where($condition)->order('sort desc, floor_id asc')->page($page,20)->select();
        $dataList = [];
        foreach($unit_list as $k=>$v){
            $list['village_id'] = $v['village_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['floor_name'] = $v['floor_name'];
            $list['floor_layer'] = $v['floor_layer'];
            $dataList[] = $list;
        }
        $count = $database_house_village_floor->where($condition)->count();
        $arr['totalPage'] = ceil($count/20);
        $arr['unit_list'] = $dataList;
        $this->returnCode(0, $arr);
    }

    //小区单元房间列表
    public function empty_village_room_list(){
        $floor_id = I('floor_id');
        if(!$floor_id){
            $this->returnCode('20090171');
        }

        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        $arr = [];
        //查询单元信息 小区信息
        $find_village_floor = $database_house_village_floor->get_unit_find($floor_id , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_floor['village_id'] , 'village_name,village_address');
        $find_info = array(
            'village_name'    =>  $find_village['village_name'],
            'village_address' =>  $find_village['village_address'],
            'floor_name'      =>  $find_village_floor['floor_name'],
            'floor_layer'     =>  $find_village_floor['floor_layer'],
            'village_id'     =>  $find_village_floor['village_id']
        );
        $arr['find_info'] = $find_info;

        $vacancy_where['floor_id'] = $floor_id;

        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room($vacancy_where , true , 'sort desc, pigcms_id asc' , 9999999);
        $vacancy_list = $vacancy_list['result']['list'];
        $dataList = [];
        foreach($vacancy_list as $k=>$v){
            $list['room_id'] = $v['pigcms_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['village_id'] = $v['village_id'];
            $list['layer'] = $v['layer'];
            $list['room'] = $v['room'];
            $list['pigcms_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['layer'] . '楼'. $v['room'].'号';
            $dataList[] = $list;
        }
        $arr['vacancy_list'] = $dataList;
        $this->returnCode(0, $arr);
    }

    //通过单元找楼号
    public function get_village_layer_list()
    {
        $floor_id = I('floor_id');
        if(!$floor_id){
            $this->returnCode('20090171');
        }

        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        $arr = [];
        //查询单元信息 小区信息
        $find_village_floor = $database_house_village_floor->get_unit_find($floor_id , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_floor['village_id'] , 'village_name,village_address');
        $find_info = array(
            'village_name'    =>  $find_village['village_name'],
            'village_address' =>  $find_village['village_address'],
            'floor_name'      =>  $find_village_floor['floor_name'],
            'floor_layer'     =>  $find_village_floor['floor_layer'],
            'village_id'     =>  $find_village_floor['village_id']
        );
        $arr['find_info'] = $find_info;
        $where_layer = [
            'status' => 1,
            'floor_id'=>$floor_id
        ];
        $layer_list = M('House_village_layer')->where($where_layer)->order('sort DESC, id ASC')->select();
        if($layer_list){
            $data_list = [];
            foreach($layer_list as $k=>$v){
                $list['layer_id'] = $v['id'];
                if(preg_match('/[\x7f-\xff]/', $v['layer_name'])) {
                    $list['layer_name'] = $v['layer_name'];
                }else{
                    $list['layer_name'] = $v['layer_name'].'层';
                }
                $list['floor_id'] = $v['floor_id'];
                $list['single_id'] = $v['single_id'];
                $data_list[] = $list;
            }
            $arr['data_list'] = $data_list;
        }else{
            $arr['data_list'] = [];
        }
        $this->returnCode(0, $arr);

    }


    //小区单元房间列表new 新,通过楼号调用
    public function empty_village_room_new_list(){
        $layer_id = I('layer_id');
        if(!$layer_id){
            $this->returnCodeError('楼层不存在');
        }
        $layer = M('House_village_layer')->where(array('id'=>$layer_id))->find();
        if(!$layer){
            $this->returnCodeError('楼层不存在');
        }
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        $arr = [];
        //查询单元信息 小区信息
        $find_village_floor = $database_house_village_floor->get_unit_find($layer['floor_id'] , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_floor['village_id'] , 'village_name,village_address');
        $find_info = array(
            'village_name'    =>  $find_village['village_name'],
            'village_address' =>  $find_village['village_address'],
            'floor_name'      =>  $find_village_floor['floor_name'],
            'floor_layer'     =>  $find_village_floor['floor_layer'],
            'village_id'     =>  $find_village_floor['village_id']
        );
        $arr['find_info'] = $find_info;

        $vacancy_where['layer_id'] = $layer_id;

        $now_user = D('User')->get_user($this->_uid);
        /*if ($now_user && $now_user['phone']) {
            $vacancy_where['_string'] = 'phone <> '.$now_user['phone'];
        }*/
        //$vacancy_where[] = ['status','in',array(1,3)];
        $vacancy_where['status'] = array('in',array(1,3));
        $vacancy_where['uid'] = array('neq',$now_user['uid']);

        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room($vacancy_where , true , 'sort desc, pigcms_id asc' , 9999999);
        $vacancy_list = $vacancy_list['result']['list'];
        $dataList = [];
        foreach($vacancy_list as $k=>$v){
            $list['layer_id'] = $v['layer_id'];
            $list['room_id'] = $v['pigcms_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['single_id'] = $v['single_id'];
            $list['village_id'] = $v['village_id'];
            $list['layer'] = $v['layer'];
            $list['room'] = $v['room'];
            $list['pigcms_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['room'];
            $dataList[] = $list;
        }
        $arr['vacancy_list'] = $dataList;
        $this->returnCode(0, $arr);
    }



    #绑定亲属==>列表
    public function empty_bind_relatives(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $database_house_village_user_vacancy = D("House_village_user_vacancy");
        $database_house_village_floor = D('House_village_floor');
        $database_village_list = D('House_village');
        $database_house_village_user_bind = D('House_village_user_bind');

        //查询用户所属业主的所有房屋列表
        $field = 'pigcms_id as bind_id,park_flag,housesize,village_id,uid,usernum,name,phone,address,layer_num,room_addrss,floor_id,parent_id,add_time,memo,type,relatives_type,vacancy_id as pigcms_id,status,reason,single_id,layer_id';
        $user_all_village_list = $database_house_village_user_bind -> get_my_village_lists($this->_uid,$field);

        $arr = [];
        foreach($user_all_village_list as $k=>&$v){
            //获取小区信息和房间信息
            $find_village_floor = $database_house_village_floor->get_unit_find($v['floor_id'] , 'floor_name,floor_layer,single_id');
            $find_village = $database_village_list->get_village_info($v['village_id'] , 'village_name,village_address');
            $v['village_name']        =  $find_village['village_name'];
            $v['village_address']     =  $find_village['village_address'];
            $v['floor_name']          =  $find_village_floor['floor_name'];
            $v['floor_layer']         =  $find_village_floor['floor_layer'];
            $room_info = $database_house_village_user_vacancy->where(['pigcms_id' => $v['pigcms_id']])->field('layer,room,house_type')->find();
            if ($room_info) {
                $v['layer_num'] = $room_info['layer'];
                $v['room_addrss'] = $room_info['room'];
                $v['house_type'] = $room_info['house_type'];
            }
            $v['address'] = $find_village['village_name'].' '.D('House_village')->get_single_floor_room($v['single_id'],$v['floor_id'],$v['layer_id'],$v['pigcms_id'],$v['village_id']);
        }
        $dataList = [];
        foreach($user_all_village_list as $k1=>$v1){
            $list['village_id'] = $v1['village_id'];
            $list['pigcms_id'] = $v1['pigcms_id'];
            $list['village_name'] = $v1['village_name'];
            $list['floor_layer'] = $v1['floor_layer'];
            $list['floor_name'] = $v1['floor_name'];
            $list['layer'] = $v1['layer_num'];
            $list['room'] = $v1['room_addrss'];
            $list['housesize'] = $v1['housesize'];
            $list['park_flag'] = $v1['park_flag'];
            $list['name'] = $v1['name'];
            $list['park_flag'] = $v1['park_flag'];
            $list['phone'] = $v1['phone'];
            $list['type'] = $v1['type'];
            // $list['room_address'] = $v1['village_name'].' '.$v1['single_name'].$v1['floor_name'].$v1['layer'].'#'.$v1['room'];
            $list['room_address'] = $v1['address'];
            $role_list_data = array();
            if(isset($v1['house_type']) && $v1['house_type'] != 1){
                $relatives_type_info = array(
                    0 => array(
                        'relatives_type' => 1,
                        'name' => '配偶'
                    ),
                    1 => array(
                        'relatives_type' => 2,
                        'name' => '父母'
                    ),
                    2 => array(
                        'relatives_type' => 3,
                        'name' => '子女'
                    ),
                    3 => array(
                        'relatives_type' => 4,
                        'name' => '亲朋好友'
                    ),
                    4 => array(
                        'relatives_type' => 5,
                        'name' => '老板'
                    ),
                    5 => array(
                        'relatives_type' => 6,
                        'name' => '人事'
                    ),
                    6 => array(
                        'relatives_type' => 7,
                        'name' => '财务'
                    ),
                );
                $role_list_data[0] = array(
                    'type'=>1,
                    'name'=>$this->config['open_house_user_name']?'亲友':'家属',
                    'relatives_type_desc'=>$relatives_type_info
                );
                $role_list_data[1] = array(
                    'type'=>2,
                    'name'=>$this->config['open_house_user_name']?'租客&社员':'租客/员工',
                    'relatives_type_desc'=>[],
                );
            }else{
                $relatives_type_info = D('House_village_user_bind')->relatives_type_info;
                if (empty($relatives_type_info)) {
                    $relatives_type_info = array(
                        0 => array(
                            'relatives_type' => 1,
                            'name' => '配偶'
                        ),
                        1 => array(
                            'relatives_type' => 2,
                            'name' => '父母'
                        ),
                        2 => array(
                            'relatives_type' => 3,
                            'name' => '子女'
                        ),
                        3 => array(
                            'relatives_type' => 4,
                            'name' => '亲朋好友'
                        ),
                    );
                }
                $role_list_data[0] = array(
                    'type'=>1,
                    'name'=>$this->config['open_house_user_name']?'亲友':'家属',
                    'relatives_type_desc'=>$relatives_type_info
                );
                $role_list_data[1] = array(
                    'type'=>2,
                    'name'=>$this->config['open_house_user_name']?'租客&社员':'租客',
                    'relatives_type_desc'=>[],
                );
            }
            $list['role_list'] = $role_list_data;
            $dataList[] = $list;
        }
        $arr['user_all_village_list_data'] = $dataList;

        $relatives_type_info = D('')->relatives_type_info;
        if (empty($relatives_type_info)) {
            $relatives_type_info = array(
                0 => array(
                    'relatives_type' => 1,
                    'name' => '配偶'
                ),
                1 => array(
                    'relatives_type' => 2,
                    'name' => '父母'
                ),
                2 => array(
                    'relatives_type' => 3,
                    'name' => '子女'
                ),
                3 => array(
                    'relatives_type' => 4,
                    'name' => '亲朋好友'
                ),
            );
        }
        $role_list_data = array();
        $role_list_data[0] = array(
            'type'=>1,
            'name'=>$this->config['open_house_user_name']?'亲友':'家属',
            'relatives_type_desc'=>$relatives_type_info
        );
        $role_list_data[1] = array(
            'type'=>2,
            'name'=>$this->config['open_house_user_name']?'租客&社员':'租客',
            'relatives_type_desc'=>[],
        );


        $arr['role_list'] = $role_list_data;

        $this->returnCode(0, $arr);





    }

    # 根据手机号 获取用户
    public function empty_bind_relatives_user(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $phone = I('relatives_user_phone');//获取输入手机号码的用户信息

        $pigcms_id = I('pigcms_id');//房间id
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }
        if(empty($phone)){
            $this->returnCode('10042001');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $where['uid'] =$this->_uid;
        $where['status'] =1;
        $user = D('User') -> field(true)->where($where)->find();
        if($phone == $user['phone']){
            $this->returnCode('20090217');
        }
        $condition['phone'] = $phone;
        $condition['status'] =1;
        $arr = [];
        $user_info = D('User') -> field(true)->where($condition)->find();
        $house_village = D('House_village')->where(array('village_id'=>$village_id))->field('property_id')->find();
        if($user_info){
            $relatives_user_uid = $user_info['uid'];
            $where_face['uid'] = $relatives_user_uid;
            $where_face['status'] = array('in','0,3');
            $face_img = M('House_face_img')->where($where_face)->select();
            if(empty($face_img)){
                $is_face_upload = false;
            }else{
                $is_face_upload = true;
            }
            $arr['nickname'] = $user_info['nickname'];
            if($user_info['avatar']){
                $arr['avatar'] = replace_file_domain($user_info['avatar']);
            }else{
                $arr['avatar'] = C('config.site_url') . '/static/images/user_avatar.jpg';
            }
            $arr['phone'] = $user_info['phone'];
            if ($house_village['property_id']) {
                $where_data_config = array('village_id'=>0,'property_id'=>$house_village['property_id'],'is_display'=>1,'is_close' => 0);
                //业主资料
                $dataList = D('House_village_data_config')->where($where_data_config)->select();
            } else{
                $dataList = [];
            }
            if (empty($dataList)) {
                $where_data_config = array('village_id'=>$village_id,'is_display'=>1,'is_close' => 0);
                //业主资料
                $dataList = D('House_village_data_config')->where($where_data_config)->select();
            }
            if(!empty($dataList)){
                foreach($dataList as $k=>&$v){

                    unset($v['acid']);
                    unset($v['add_time']);
                    unset($v['sort']);
                    unset($v['village_id']);
                    unset($v['is_display']);
                    if($v['type'] == 2){
                        if($v['is_system'] == 1){
                            $v['use_field'] = D('House_village')->get_system_value($v['key']);
                        }else{
                            $v['use_field'] = explode(',',$v['use_field']);
                        }
                    }elseif($v['type'] == 3){

                        $v['use_field'] = [];
                    }else{
                        $v['use_field'] = [];
                    }
                    $v['value'] = '';

                }

                $arr['dataList'] = $dataList;
            }else{
                $arr['dataList'] = [];
            }
        }else{
//            $arr=$this->getObj();

            //增加渠道二维码以及物业二维码
            $user = D('User') -> field(true)->where($condition)->find();
            if($user['openid']){//有,则关注过
                $arr['qrcode_url'] = '';
                $arr['qrcode_url_status'] = 3;
            }else{
                if($house_village){
                    //物业二维码
                    $weixin_bind = D('Weixin_bind')->where(array('mer_id' => $house_village['property_id'], 'type' => 2))->find();
                    if($weixin_bind){
                        $url = urlencode($weixin_bind['qrcode_url']);
                        $arr['qrcode_url'] = D('Image')->wx_image_download($url,$house_village['property_id']);
//                        $arr['qrcode_url'] = $this->config['site_url'].'/index.php?c=Image&a=wx_image_download&url='.urlencode($weixin_bind['qrcode_url']).'&path='.$house_village['property_id'];
                    }else{
//                    $pay_qrcode_url = $this->config['site_url'] . '/index.php?c=Recognition&a=get_tmp_qrcode&qrcode_id=' . (62000000000000 + $pigcms_id);
                        $pay_qrcode_url= $qrcode_return = D('Recognition')->get_tmp_qrcode((2700000000 + $pigcms_id));
                        if($pay_qrcode_url['error_code'] == false){
                            $arr['qrcode_url'] = $pay_qrcode_url['ticket'];
                        }else{
                            $arr['qrcode_url'] = $this->config['wechat_qrcode'];
                        }


                    }
                }
            }

        }
        $arr['set_id_code'] = D('House_village')->where(array('village_id'=>$village_id))->getField('set_id_code');
        $arr['face_status'] = D('House_village_about_config')->where(array('village_id'=>$village_id))->getField('face_status');
        $my_face_door_switch = $this->config['my_face_door_switch']?1:0;
        if ($my_face_door_switch==1) {
            // 用户端人脸入口，关闭后用户端相关人脸相关入口均会隐藏
            $arr['face_status'] = 3;
        }
        $arr['uid'] = isset($relatives_user_uid)?$relatives_user_uid:0;
        $arr['is_face_upload'] = isset($is_face_upload)?$is_face_upload:false;
        $this->returnCode(0, $arr);

    }

    //绑定家属添加==>郭先森==>未测试
    public function bind_relatives_add()
    {
        $database_house_village_user_vacancy = D("House_village_user_vacancy");
        $database_house_village_floor = D('House_village_floor');
        $database_village_list = D('House_village');
        $database_house_village_user_bind = D('House_village_user_bind');

        $type = trim($_POST['type']);//角色身份
        if(empty($type)){
            $this->returnCodeError('角色为必填项！');
        }
        if($type == 1){
            $relatives_type = I('relatives_type');
            if(empty($relatives_type))
                $this->returnCodeError('请选择关系！');
        }
        $phone = trim(I('phone'));
        $name = trim(I('name'));
        $pigcms_id = intval(I('pigcms_id'));

        $where_bind_info['type'] = array("in" , "0,3");
        $where_bind_info['status'] = 1;
        $where_bind_info['vacancy_id'] = $pigcms_id;
        $bind_info = $database_house_village_user_bind->where($where_bind_info)->find();
        $set_id_code = M('House_village')->where(['village_id'=>$bind_info['village_id']])->getField('set_id_code');
        if($set_id_code == 1){
            if(!$_POST['id_card']){
                $this->returnCodeError('身份证号码不能为空！');
            }
            if(is_idcard($_POST['id_card']) == false){
                $this->returnCodeError('请填写正确的身份证号码');
            }
            $bind_data['id_card'] = $_POST['id_card'];
        }
        $parent_id = $bind_info['pigcms_id'];
        $data_post = $_POST['dataList'];
        if($data_post){
            foreach($data_post as $k=>$v){
                if($v['is_must'] == 1 && empty($v['value'])){
                    $this->returnCodeError($v['title'].'为必填项！');
                }
            }
            $arr_data = [];
            foreach($data_post as $kk=>$vv){
                if($vv['value']){
                    $arr1[$vv['key']] = array(
                        'type'=>$vv['type'],
                        'is_must'=>$vv['is_must'],
                        'key'=>$vv['key'],
                        'title'=>$vv['title'],
                        'value'=>$vv['value'],

                    );
                }else{
                    $arr1[$vv['key']] = array(
                        'type'=>$vv['type'],
                        'is_must'=>$vv['is_must'],
                        'key'=>$vv['key'],
                        'title'=>$vv['title'],
                        'value'=>'',

                    );
                }

                $arr_data = $arr1;
            }
            $bind_data['authentication_field'] = serialize($arr_data);
        }else{
            $bind_data['authentication_field'] = '';
        }
        if(!$this->config['international_phone'] && !preg_match('/^[0-9]{11}$/',$phone)){
            $this->returnCode('20042003');
        }

        $uid = D('User')->get_user_by_phone($phone);

        if($uid > 0){
            $bind_data['uid'] = $uid;
            $face_status = D('House_village_about_config')->where(array('village_id'=>$bind_info['village_id']))->getField('face_status');
            $my_face_door_switch = $this->config['my_face_door_switch']?1:0;
            if ($my_face_door_switch==1) {
                // 用户端人脸入口，关闭后用户端相关人脸相关入口均会隐藏
                $face_status = 3;
            }
            if($face_status == 1){
                $where_face['uid'] = $uid;
                $where_face['status'] = array('in','0,3');
                $face_imgs = D('House_face_img')->where($where_face)->select();
                if(empty($face_imgs)){
                    $this->returnCode('20090171');
                }
            }
        }else{
            $this->returnCode('20090218');
        }

        $bind_data['housesize'] = I('housesize');
        $bind_data['park_flag'] = I('park_flag');


        $vacancy_condition['pigcms_id'] = $pigcms_id;

        $bind_info = $database_house_village_user_vacancy->where($vacancy_condition)->find();

        if($phone == $bind_info['phone']){
            $this->returnCode('20090196');
        }

        $bind_condition['parent_id'] =   $parent_id;
        $bind_condition['phone']     =   $phone;
        $bind_condition['type']      =   $type;
        $bind_condition['status']    =   1;

        $family_bind_info = $database_house_village_user_bind->where($bind_condition)->find();

        //判断是否被拒绝 如果不被拒绝再提交的 应该删除之前拒绝的信息 重新添加
        $bind_condition_not['parent_id'] = $parent_id?$parent_id:0;
        $bind_condition_not['phone'] = $phone;
        $bind_condition_not['type'] = $type;
        $bind_condition_not['status'] = array('in' , '0,2');
        $family_bind_info_not = $database_house_village_user_bind->where($bind_condition_not)->find();
        if($family_bind_info_not){
            fdump('>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            fdump($_SERVER,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            fdump('houseapi--'.__FUNCTION__,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            $user_del_info = $database_house_village_user_bind->where($bind_condition_not)->select();
            fdump($user_del_info,'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            $database_house_village_user_bind->where($bind_condition_not)->delete();
            fdump($database_house_village_user_bind->_sql(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
            fdump($database_house_village_user_bind->getDbError(),'api/log/'.date('Ymd').'/house_user_bind/user_bind_delete_log',true);
        }

        if($family_bind_info){
            $this->returnCode('20090219');
        }

        $floor_condition['floor_id'] =  $bind_info['floor_id'];
        $floor_info = $database_house_village_floor->where($floor_condition)->find();

        $bind_data['village_id'] = $bind_info['village_id'];
        $bind_data['address']    = $floor_info['floor_name'].$floor_info['floor_layer'].$bind_info['layer']."#".$bind_info['room'];
        $bind_data['layer_num']  = $bind_info['layer'];
        $bind_data['layer_id']  = $bind_info['layer_id'] ? $bind_info['layer_id'] :'';
        $bind_data['room_addrss']    = $bind_info['room'];
        $bind_data['single_id']   = $bind_info['single_id'];
        $bind_data['floor_id']   = $bind_info['floor_id'];
        $bind_data['vacancy_id']    =  $pigcms_id;
        $bind_data['housesize'] =  $bind_info['housesize'];
        $bind_data['park_flag'] =  $bind_info['park_flag'];

        $bind_data['uid'] = $uid;
        $bind_data['name'] = $name;
        $bind_data['type'] = $type;
        if($type == 1){
            $bind_data['relatives_type'] = $relatives_type;
        }else{
            $bind_data['relatives_type'] = '';
        }
        $bind_data['status'] = 1;
        $bind_data['phone'] = $phone;
        $bind_data['add_time'] = time();
        $bind_data['pass_time'] = time();
        $bind_data['usernum'] = rand(0,99999) . '-' . time();
        $bind_data['parent_id'] = $parent_id?$parent_id:0;
        $bind_data['memo'] = "";
        // 手机号不能与当前房屋中待审核和审核通过的手机号一样
        if ($phone) {
            $bind_condition = [];
            $bind_condition['vacancy_id'] = $bind_data['vacancy_id'];
            $bind_condition['phone'] = $phone;
            $bind_condition['type'] = ['in', [0,1,2,3]];
            $bind_condition['status'] = array('in' , [1,2]);
            $other_bind_info = D('House_village_user_bind')->where($bind_condition)->find();
            if($other_bind_info){
                $this->returnCodeError('该手机号已绑定或已申请绑定此房间');
            }
        }
        // 姓名不能与当前房屋中待审核和审核通过的姓名一样
        if ($name) {
            $bind_condition = [];
            $bind_condition['vacancy_id'] = $bind_data['vacancy_id'];
            $bind_condition['name'] = $name;
            $bind_condition['type'] = ['in', [0,1,2,3]];
            $bind_condition['status'] = array('in' , [1,2]);
            $other_bind_info = D('House_village_user_bind')->where($bind_condition)->find();
            if($other_bind_info){
                $this->returnCodeError("{$name}已绑定或已申请绑定此房间");
            }
        }
        $insert_id = $database_house_village_user_bind->data($bind_data)->add();
        if($insert_id){
            if (intval($insert_id)>0) {
                $change_param = [];
                $change_param['pigcms_id'] = $insert_id;
                D('House_village_user_vacancy')->change_user_bind_number($change_param);
            }
            //todo 用户同步写入属性表记录
            invoke_v20_service('\app\community\model\service\TaskReleaseService/userAttributeRecord', ['pigcms_id'=>$insert_id,'field'=>$bind_data['authentication_field']]);
            $this->returnCodeOk('添加成功!');
        }else{
            fdump($bind_data,'bind_relatives_add');
            fdump($database_house_village_user_bind->getDbError(),'bind_relatives_add',1);
            $this->returnCodeError('添加失败!');
        }
    }

    public function express_adver()
    {
        $village_id = I('village_id');//社区id
        if(empty($village_id)){
            $this->returnCode('20090003');
        }

        $equipment_id = I('equipment_id');//设备id
        if(empty($equipment_id)){
            $this->returnCode('20090225');
        }
        $express = M('Intelligence_express')->where(array('equipment_id'=>$equipment_id))->find();
        if(empty($express)){
            $this->returnCode('20090226');
        }
        $adver_list = M('House_open_door_adver')->order('add_time DESC')->where(array('status'=>1,'intelligent_hardware_type'=>2, 'equipment_type'=>$express['screen_size_type'], 'begin_time' => array('elt', time()), 'end_time' => array('egt', time())))->select();
        $adver_village_list = M('Adver_village')->where(array('status'=>1,'village_id'=>$village_id))->getField('adver_id,village_id');


        $adver_msg = array();
        if ($adver_list) {
            foreach ($adver_list as $item) {

                if ($adver_village_list && $adver_village_list[$item['id']]) {
                    $mediaType = 'image';
                    if (1==$item['advert_type']) {
                        $mediaType = 'video';
                    }
                    $advert = array(
                        'adver_id'=>$item['id'],
                        'title' => $item['name'],
                        'media' => replace_file_domain($item['android_pic']),
                        'mediaType' => $mediaType,
                        'duration' => $item['play_time'],
//                        'startDate' => $item['begin_time'],
//                        'endDate' => $item['end_time'],
                    );
                    $adver_msg[] = $advert;
                }
            }
        }
        $arr = array();
        $arr['adver_msg'] = $adver_msg;
        $base_url = D('House_village')->base_url;
        if($this->config['express_qrcode'] == 0){//网页
            $url = $this->config['site_url'].'/index.php?c=Recognition&a=get_own_qrcode_html&down=true&qrCon=';

            $qrcode_url = $url.urlencode($this->config['site_url'].$base_url . 'pages/village/my/selectExpress?equipment_id='.$equipment_id);
            $img_url = $this->config['site_url'].U('get_own_qrcode',array('qrCon'=>urlencode(htmlspecialchars_decode($qrcode_url)),'size'=>$_GET['size'],'down'=>$_GET['down']));
            $arr['qrcode'] = $img_url;

        }elseif($this->config['express_qrcode'] == 1){//公众号二维码

        }
        $this->returnCode(0, $arr);
    }
    public function get_qrcodes(){
        $url = I('url');
        if(!$url){
            $this->returnCodeError('参数异常');
        }
        $url = str_replace("amp;","",$url);
        $img_url = $this->config['site_url'].U('get_own_qrcode',array('qrCon'=>urlencode(htmlspecialchars_decode($url)),'size'=>$_GET['size'],'down'=>$_GET['down']));
        $arr['qrcode'] = $img_url;
        $this->returnCode(0, $arr);
    }
    public function get_own_qrcode(){
        header('Content-Type: image/png');
        ob_clean();
        $qrCon = $_GET['qrCon'];
        import('@.ORG.phpqrcode');
        $size = $_GET['size'] ? $_GET['size']: 10;
        $is_down = $_GET['down'] ? true: false;

        QRcode::png(htmlspecialchars_decode(urldecode($qrCon)),false,0,$size,1,$is_down);
    }

    public function exposure_number()
    {
        $adver_id = I('adver_id');
        if(empty($adver_id)){
            $this->returnCode('10080004');
        }
        D('House_open_door_adver')->where(array('id'=>$adver_id))->setInc('exposure_number');
        $arr = [];
        $res = D('House_open_door_adver')->where(array('id'=>$adver_id))->find();
        $arr['exposure_number'] = $res['exposure_number'];
        $this->returnCode(0, $arr);
    }

    public function get_equipment_log_lat()
    {
        $equipment_id = I('equipment_id');
        if(empty($equipment_id)){
            $this->returnCode('10044004');
        }

        $long = I('long','');
        $lat = I('lat','');
        M('Intelligence_express')->where(array('equipment_id'=>$equipment_id))->save(array('long'=>$long,'lat'=>$lat));
    }


    public function authentication_config_list()
    {
        if($this->config['express_user_auth'] == 0){
            $this->returnCode('20090230');
        }
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $arr = [];
        $authentication_wenben = [];
        $authentication_info = D('Express_authentication')->where(array('uid'=>$this->_uid))->find();
        if($authentication_info){
            unset($authentication_info['authentication_price']);
            $authentication_info['authentication_field'] = unserialize($authentication_info['authentication_field']);
            $arr['authentication_info'] = $authentication_info;
            if($authentication_info['authentication_status'] == 3){
                $authentication_config_list = D('Express_authentication_config')->order('type asc')->select();
                $data_list_wenben = [];
                foreach ($authentication_config_list as $k => $v) {
                    if($v['type'] == 1){
                        if($authentication_info['authentication_field'][$v['key']]['value']){
                            $list['value'] = $authentication_info['authentication_field'][$v['key']]['value'];
                        }else{
                            $list['value'] = '';
                        }
                    }else{
                        if($authentication_info['authentication_field'][$v['key']]['value']){
                            $list['value'] = replace_file_domain($authentication_info['authentication_field'][$v['key']]['value']);
                        }else{
                            $list['value'] = '';
                        }
                    }
                    $list['title'] = $v['title'];
                    $list['key'] = $v['key'];
                    $list['type'] = $v['type'];
                    $data_list_wenben[] = $list;
                }

                $arr['data_list'] = $data_list_wenben;
                $this->returnCode(0, $arr);
            }elseif($authentication_info['authentication_status'] == 4){
                $this->returnCode('20090228');
            }elseif($authentication_info['authentication_status'] == 1){
                $this->returnCode('73000021');
            }
        }else{
            $authentication_config_list = D('Express_authentication_config')->order('type asc')->select();
            if (empty($authentication_config_list)) {
                $this->returnCode('20090227');
            }
            $data_list_wenben = [];
            foreach ($authentication_wenben as $k => $v) {
                $list['value'] = '';
                $list['title'] = $v['title'];
                $list['key'] = $v['key'];
                $list['type'] = $v['type'];
                $data_list_wenben[] = $list;
            }
            $arr['data_list'] = $data_list_wenben;
            $arr['authentication_info'] = '';
            $this->returnCode(0, $arr);
        }


    }

    public function authentication_data()
    {
        if($this->config['express_user_auth'] == 0){
            $this->returnCode('20090230');
        }
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $data['uid'] =  $this->_uid;
        $data['authentication_status'] = 1;
        $data['authentication_time'] = time();
        $authentication_id = I('authentication_id','');
        unset($_POST['imgFile']);
        unset($_POST['authentication_id']);
        foreach ($_POST['authentication_field'] as $key => $value) {
            if(!$value['value']){
                $this->returnCode('20090186');
            }
        }
        $data['authentication_field'] = serialize($_POST['authentication_field']);
        if($authentication_id){
            $res = D('Express_authentication')->where(array('authentication_id'=>$authentication_id))->data($data)->save();
            if($res){
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                $this->returnCodeOk(L_('提交失败,请重试!'));
            }
        }else{
            $res = D('Express_authentication')->data($data)->add();
            if($res){
                $this->returnCodeOk(L_('提交审核成功'));
            }else{
                $this->returnCodeOk(L_('提交失败,请重试!'));
            }
        }
    }

    public function authentication_image()
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => '上传的文件超过了 php.ini 中 upload_max_filesize 选项限制的值',
            UPLOAD_ERR_FORM_SIZE => '上传文件的大小超过了 HTML 表单中 MAX_FILE_SIZE 选项指定的值',
            UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败'
        ];
        if ($_FILES['imgFile']['error'] === UPLOAD_ERR_OK) {
            $image = D('Image')->handle(0, 'authentication', 2, array('size' => 10), false);
            if ($image['error']) {
                $this->returnCode(1001, [], $image['message']);
            } else {
                $imageUrl = replace_file_domain($image['url']['imgFile']);
                $imageUrl_path = $image['url']['imgFile'];
                $this->returnCode(0, ['url' => thumb_img($imageUrl, 200, 200, 'fill'),'imageUrl_path'=>$imageUrl_path, 'imageUrl'=>$imageUrl ]);
            }
        } else {
            $this->returnCode(1001, [], isset($errors[$_FILES['imgFile']['error']]) ? $errors[$_FILES['imgFile']['error']] : '上传失败');
        }
    }


    //快递列表
    public function express_num_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $type = I('type','1');//1已取 2 存(待取)
        if(empty($type)){
            $this->returnCode('20090229');
        }
        $arr = [];
        $now_user = D('User')->get_user($this->_uid);
        $express_num_log = [];
        if($now_user){
            $authentication_info = D('Express_authentication')->where(array('uid'=>$now_user['uid']))->find();
            if($authentication_info){
                //工作人员
                $condition['type'] = $type;
                $condition['uid'] = $now_user['uid'];
                if(I('keyword')){
                    $condition['pickup_code|express_odd_numbers'] = I('keyword');
                }
                $express_num_log = M('Express_num_log')->where($condition)->select();
                $arr['user_type'] = 1;
                $arr['user_type_desc'] = '工作人员';
            }else{
                //业主
                $condition['type'] = $type;
                $condition['phone'] = $now_user['phone'];
                $express_num_log = M('Express_num_log')->where($condition)->select();
                $arr['user_type'] = 2;
                $arr['user_type_desc'] = '用户';
            }
        }else{
            $this->error('10052001');
        }
        $dataList = [];
        foreach($express_num_log as $k=>$v){
            $list['express_name'] = $v['express_name'];//快递名
            $list['express_odd_numbers'] = $v['express_odd_numbers']; //快递单号
            $list['name'] = empty($v['name'])?'':$v['name'];//用户名
            $list['phone'] = $v['phone'];
            $list['store_time'] = empty($v['store_time'])?'':date('Y-m-d H:i:s',$v['store_time']);//存放时间
            if($v['type'] == 1){
                $list['desc'] = '已取件';
                $list['status'] = 1;
                $list['end_time'] = empty($v['end_time'])?'':date('Y-m-d H:i:s',$v['end_time']);
            }elseif($v['type'] == 2){
                $list['desc'] = '未取件';
                $list['status'] = 2;
                $list['end_time'] = '';
            }
            $dataList[] = $list;
        }
        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);
    }

    //点击存
    public function express_num_add_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $equipment_num = I('equipment_id');
        $authentication_info = D('Express_authentication')->where(array('uid'=>$this->_uid))->find();
        if(empty($authentication_info)){
            $this->returnCode('20090238');
        }
        if($authentication_info['authentication_status'] == 1){
            $this->returnCode('20090231');
        }elseif($authentication_info['authentication_status'] == 3){
            $this->returnCode('20090232');
        }elseif($authentication_info['authentication_status'] == 4){
            $this->returnCode('20090228');
        }

        $int_express = M('Intelligence_express')->where(array('equipment_id'=>$equipment_num))->find();
        if(empty($int_express)){
            $this->returnCode('20090233');
        }
        $express_small = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0,'type'=>0))->find();
        $express_in = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0,'type'=>1))->find();
        $express_max = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0,'type'=>2))->find();

        $arr = [];
        $express_count = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0))->count();
        $express_small_count = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0,'type'=>0))->count();
        $express_in_count = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0,'type'=>1))->count();
        $express_max_conunt = M('Express_num')->where(array('equipment_id'=>$int_express['id'],'is_null'=>0,'type'=>2))->count();
        if($express_count){
            $arr['express_count']  = $express_count;
        }else{
            $arr['express_count']  = 0;
        }
        if($express_small_count){
            $arr['express_small_count']  = $express_small_count;
        }else{
            $arr['express_small_count']  = 0;
        }
        if($express_in_count){
            $arr['express_in_count']  = $express_in_count;
        }else{
            $arr['express_in_count']  = 0;
        }
        if($express_max_conunt){
            $arr['express_max_conunt']  = $express_max_conunt;
        }else{
            $arr['express_max_conunt']  = 0;
        }

        $menus_list = array();
        if($express_small){
            $menus_list[0] = array(
                'name'=>'小号',
                'value'=>$express_small['id'],
                'type'=>'1'
            );
        }else{
            $menus_list[0] = array(
                'name'=>'小号',
                'value'=>'0',
                'type'=>'1'
            );
        }
        if($express_in){
            $menus_list[1] = array(
                'name'=>'中号',
                'value'=>$express_in['id'],
                'type'=>'2'
            );
        }else{
            $menus_list[1] = array(
                'name'=>'中号',
                'value'=>'0',
                'type'=>'2'
            );
        }
        if($express_max){
            $menus_list[2] = array(
                'name'=>'大号',
                'value'=>$express_max['id'],
                'type'=>'3'
            );
        }else{
            $menus_list[2] = array(
                'name'=>'大号',
                'value'=>'0',
                'type'=>'3'
            );
        }
        $arr['list'] = $menus_list;
        $this->returnCode(0, $arr);
    }

    //快递存
    public function express_num_add()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $express_odd_numbers = I('express_odd_numbers');
        $equipment_num = I('equipment_id');//设备
        if(empty($equipment_num)){
            $this->returnCode('20090233');
        }
        $express_num_id = I('express_num_id');//盒子id
        if(empty($express_num_id)){
            $this->returnCode('20090235');
        }
        $authentication_info = D('Express_authentication')->where(array('uid'=>$this->_uid))->find();
        if(empty($authentication_info)){
            $this->returnCode('20090238');
        }
        if($authentication_info['authentication_status'] == 1){
            $this->returnCode('20090231');
        }elseif($authentication_info['authentication_status'] == 3){
            $this->returnCode('20090232');
        }elseif($authentication_info['authentication_status'] == 4){
            $this->returnCode('20090228');
        }

        if(empty($express_odd_numbers)){
            $this->returnCode('20090047');
        }
        $phone = I('phone');
        if(empty($phone)){
            $this->returnCode('20090068');
        }
        $name = I('name');
        $express_name = I('express_name');//快递名称

        $data['type'] = 2;
        $data['pickup_code'] = createRandomStr(6,true);
        $data['express_odd_numbers'] = $express_odd_numbers;
        $data['create_time'] = time();
        $data['equipment_id'] = $equipment_num;
        $data['store_time'] = time();
        $data['name'] = $name;
        $data['phone'] = $phone;
        $data['express_uid'] = $this->_uid;
        $data['express_name'] =$express_name;
        $data['express_num_id'] = $express_num_id;

        $insert_id = M('Express_num_log')->data($data)->add();
        if($insert_id){
            M('Express_num')->where(array('equipment_id'=>$express_num_id))->save(array('is_null'=>1));
            $this->returnCodeOk(L_('存放成功'));
        }else{
            $this->returnCodeOk(L_('存放失败,请重试!'));
        }
    }

    public function get_train_express()
    {
        $equipment_id = I('equipment_id');
        if(empty($equipment_id)){
            $this->returnCode('20090233');
        }
        $express_num_id = I('express_num_id');//盒子id
        if(empty($express_num_id)){
            $this->returnCode('20090235');
        }
        $res = M('Express_path')->where(array('equipment_id'=>$equipment_id,'express_num_id'=>$express_num_id))->find();
        $arr = [];
        if($res){
            $arr['type'] = $res['type'];
        }else{
            $arr['type'] = 0;
        }

        $this->returnCode(0, $arr);
    }

    //轮训请求设备,查询是否开门轨迹
    public function add_train_express()
    {
        $equipment_id = I('equipment_id');
        if(empty($equipment_id)){
            $this->returnCode('20090233');
        }
        $express_num_id = I('express_num_id');//盒子id
        if(empty($express_num_id)){
            $this->returnCode('20090235');
        }
        $type = I('type');
        $data['equipment_id'] = $equipment_id;
        $data['express_num_id'] = $express_num_id;
        $data['type'] = $type;
        if($data){
            $data['add_time'] = time();
            M('Express_path')->data($data)->add();
        }

    }

    //快递取
    public function express_num_edit()
    {

        $pickup_code = I('pickup_code');
        if(empty($pickup_code)){
            $this->returnCode('20090234');
        }
        $equipment_id = I('equipment_id');
        if(empty($equipment_id)){
            $this->returnCode('20090233');
        }
        $num_log = M('Express_num_log')->where(array('pickup_code'=>$pickup_code))->find();
        if(!$num_log){
            $this->returnCode('20090236');
        }

        $voice_mp3 = '';
        if (!$this->config['door_open_voice']) {
            $voice_mp3 = file_domain() . $this->config['door_open_voice'];

        } elseif ($this->config['door_open_voice_words']) {
            $msg = $this->config['door_open_voice_words'];
            $voice_return = json_decode($this->voice_baidu(), true);
            $voice_access_token = $voice_return['access_token'];
            $voice_mp3 = 'http://tsn.baidu.com/text2audio?vol=15&tex=' . urlencode($msg) . '&lan=zh&tok=' . $voice_access_token . '&ctp=1&cuid=9B9A62EE-3EE8-45E0-9C06-2E3245AE3FF5&.mp3';
        }

        $arr = [];
        $arr['voice_mp3'] = $voice_mp3;
        $this->returnCode(0, $arr);

    }



    // 开门语音获取
    private function voice_baidu()
    {
        static $return;

        if (empty($return)) {
            $voice_baidu = "https://openapi.baidu.com/oauth/2.0/token?grant_type=client_credentials&client_id=XU7nTWQzS9vn32bckmrhHbTu&client_secret=1375720f23eed9b7b787e728de5dd1c2";
            import('ORG.Net.Http');
            $return = Http::curlGet($voice_baidu);
        }
        return $return;
    }


    //二维码
    public function click_qrcode()
    {
        $equipment_num = I('equipment_id');
        if(empty($equipment_num)){
            $this->returnCode('10044004');
        }
        $base_url = D('House_village')->base_url;
        if($this->config['express_qrcode'] == 0){//网页
            $url = $this->config['site_url'].'/index.php?c=Recognition&a=get_own_qrcode_html&down=true&qrCon=';

            $qrcode_url = $url.urlencode($this->config['site_url'].$base_url . 'pages/village/my/selectExpress?equipment_num='.$equipment_num);
            $arr = [];
            $arr['qrcode'] = $qrcode_url;
            $this->returnCode(0, $arr);
        }elseif($this->config['express_qrcode'] == 1){//公众号二维码
            $qrcode_url = $this->config['site_url'].'/index.php?g=Index&c=Recognition&a=see_qrcode&type=house&id=50&img=1';

            $arr = [];
            $arr['qrcode'] = $qrcode_url;
            $this->returnCode(0, $arr);
        }
    }


    //任务列表
    public function my_task_list()
    {

        $week = array('周一','周二','周三','周四','周五','周六','周日');
        if (empty($this->_uid)) {
            $this->returnCode('20000009');

        }
        $aPage = I('page',1);
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid'],'status'=>1))->select();
        if(empty($qrcode_person)){
            $this->returnCode('20090239');
        }
        $person = [];
        foreach($qrcode_person as $k1=>$v){

            $person[] = $v['cate_id'];
        }
        $where['id'] = array('in',$person);
        $dataList = D('Wisdom_qrcode_cate')->where($where)->page($aPage,15)->select();
        foreach($dataList as $k=>&$v){
            $v['add_time'] = date('Y-m-d');
            $v['cate_id'] = $v['id'];
            $qrcode_count = M('Wisdom_qrcode')->where(array('cate_id'=>$v['id']))->count();
            $v['total_num'] =$qrcode_count;
            $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid'],'cate_id'=>$v['id']))->find();
            if($qrcode_person){
                if($qrcode_person['record_type'] == 1){
                    $v['record_type'] = 1;
                    $v['record_type_desc'] = '每天';
                    $qrcode = M('Wisdom_qrcode')->where(array('cate_id'=>$v['id']))->select();
                    foreach($qrcode as $k1=>$v1){
                        $qrcode_num[] =  $v1['id'];
                    }
                    $record_log['qrcode_id'] = array('in',$qrcode_num);
                    $record_log['cate_id'] = $v['id'];
                    $dates = date('Y-m-d',time());
                    $start_time = strtotime($dates.' '.$qrcode_person['start_time']);
                    $end_time =strtotime($dates.' '.$qrcode_person['end_time']);
                    $record_log['add_time'] = array('between',array($start_time,$end_time));
                    $record_log_count = M('Wisdom_qrcode_record_log')->where($record_log)->count();
                    if($record_log_count){
                        if($record_log_count < $qrcode_count){
                            $v['desc'] = '待完成';
                            $v['desc_status'] = 1;
                            $v['num'] = ($qrcode_count- $record_log_count).'/'.$qrcode_count;
                        }else{
                            $v['desc'] = '已完成';
                            $v['desc_status'] = 2;
                            $v['num'] = $qrcode_count.'/'.$qrcode_count;
                        }
                    }else{
                        $v['desc'] = '待完成';
                        $v['desc_status'] = 1;
                        $v['num'] = '0'.'/'.$qrcode_count;
                    }
                    $v['record_time_one'] = $qrcode_person['start_time'].'-'.$qrcode_person['end_time'];
                    $v['record_time_two'] = '';
                    $v['record_time_three'] = '';
                }elseif($qrcode_person['record_type'] == 2){
                    $v['record_type'] = 2;
                    $v['record_type_desc'] = '每周 ';
                    if($qrcode_person['record_time']){
                        $v['record_type_desc'] .=  '(';
                    }
                    $record_time = explode(',',$qrcode_person['record_time']);
                    if(in_array('1',$record_time)){
                        $v['record_type_desc'] .= '周一,';
                    }

                    if(in_array('2',$record_time)){
                        $v['record_type_desc'] .= '周二,';
                    }
                    if(in_array('3',$record_time)){
                        $v['record_type_desc'] .= '周三,';
                    }
                    if(in_array('4',$record_time)){
                        $v['record_type_desc'] .= '周四,';
                    }
                    if(in_array('5',$record_time)){
                        $v['record_type_desc'] .= '周五,';
                    }
                    if(in_array('6',$record_time)){
                        $v['record_type_desc'] .= '周六,';
                    }
                    if(in_array('7',$record_time)){
                        $v['record_type_desc'] .= '周日,';
                    }

                    $v['record_type_desc'] = rtrim($v['record_type_desc'],',');

                    if($qrcode_person['record_time']){
                        $v['record_type_desc'] .=  ')';
                    }

                    $qrcode = M('Wisdom_qrcode')->where(array('cate_id'=>$v['id']))->select();
                    foreach($qrcode as $k1=>$v1){
                        $qrcode_num[] =  $v1['id'];
                    }
                    $record_log['qrcode_id'] = array('in',$qrcode_num);
                    $record_log['cate_id'] = $v['id'];
                    $record_time = explode(',',$qrcode_person['record_time']);
                    $dates = date('w',time());
                    if(in_array($dates,$record_time)){
                        $dates = date('Y-m-d',time());
                        $start_time = strtotime($dates.' '.$qrcode_person['start_time']);
                        $end_time =strtotime($dates.' '.$qrcode_person['end_time']);
                        $record_log['add_time'] = array('between',array($start_time,$end_time));
                        $record_log_count = M('Wisdom_qrcode_record_log')->where($record_log)->count();
                        if($record_log_count){
                            if($record_log_count < $qrcode_count){
                                $v['desc'] = '待完成';
                                $v['desc_status'] = 1;
                                $v['num'] = ($qrcode_count- $record_log_count).'/'.$qrcode_count;
                            }else{
                                $v['desc'] = '已完成';
                                $v['num'] = $qrcode_count.'/'.$qrcode_count;
                                $v['desc_status'] = 2;
                            }
                        }else{
                            $v['desc'] = '待完成';
                            $v['desc_status'] = 1;
                            $v['num'] = '0'.'/'.$qrcode_count;
                        }

                    }else{
                        $v['desc'] = '未来计划';
                        $v['desc_status'] = 3;
                        $v['num'] = '0'.'/'.$qrcode_count;
                    }
                    $v['record_time_one'] = '';
                    $v['record_time_two'] = $qrcode_person['start_time'].'-'.$qrcode_person['end_time'];
                    $v['record_time_three'] = '';
                }elseif($qrcode_person['record_type'] == 3){
                    $v['record_type'] = 3;
                    $v['record_type_desc'] = '每月 ('.$qrcode_person['record_time'].')';

                    $qrcode = M('Wisdom_qrcode')->where(array('cate_id'=>$v['id']))->select();
                    foreach($qrcode as $k1=>$v1){
                        $qrcode_num[] =  $v1['id'];
                    }
                    $record_log['qrcode_id'] = array('in',$qrcode_num);
                    $record_log['cate_id'] = $v['id'];
                    $record_time = explode(',',$qrcode_person['record_time']);
                    $dates = date('d',time());
                    if(in_array($dates,$record_time)){
                        $dates = date('Y-m-d',time());
                        $start_time = strtotime($dates.' '.$qrcode_person['start_time']);
                        $end_time =strtotime($dates.' '.$qrcode_person['end_time']);
                        $record_log['add_time'] = array('between',array($start_time,$end_time));
                        $record_log_count = M('Wisdom_qrcode_record_log')->where($record_log)->count();
                        if($record_log_count){
                            if($record_log_count < $qrcode_count){
                                $v['desc'] = '待完成';
                                $v['desc_status'] = 1;
                                $v['num'] = ($qrcode_count- $record_log_count).'/'.$qrcode_count;
                            }else{
                                $v['desc'] = '已完成';
                                $v['desc_status'] = 2;
                                $v['num'] = $qrcode_count.'/'.$qrcode_count;
                            }
                        }else{
                            $v['desc'] = '待完成';
                            $v['desc_status'] = 1;
                            $v['num'] = '0'.'/'.$qrcode_count;
                        }


                    }else{
                        $v['desc'] = '未来计划';
                        $v['desc_status'] = 3;
                        $v['num'] = '0'.'/'.$qrcode_count;
                        $dates = date('d',time());
                        $arr1=$record_time;
                        $arr1[]=$dates;
                        sort($arr1);
                        $key = array_search($dates,$arr1);
                        $v['record_time_one'] = '';
                        $v['record_time_two'] = '';
                        $v['record_time_three'] = date('Y-m',time()).'-'.$arr1[$key+1];
                    }

                }
            }else{
                $v['record_type'] = 0;
                $v['record_type_desc'] = '';
            }
        }
        $arr = [];
        $arr['task_list'] = $dataList;
        $this->returnCode(0, $arr);
    }



    //任务详情列表==>地图显示点
    public function task_qrcode_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $cate_id = I('cate_id');
        if(empty($cate_id)){
            $this->returnCode('20090202');
        }
        $arr = [];
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }
        $qrcode_list = M('Wisdom_qrcode')->where(array('cate_id'=>$cate_id))->order('num_id')->select();
        $qrcode_count = M('Wisdom_qrcode')->where(array('cate_id'=>$cate_id))->count();
        $longlatClass = new longlat();
        $qrcode_uncount = 0;
        $record_log_counts = 0;
        $count1=$qrcode_count;
        foreach($qrcode_list as $k=>&$v){
            $v['qrcode_id'] = $v['id'];
            $v['record_name'] = $v['num_id'].$v['name'];
            unset($v['add_time']);
            unset($v['image_path']);
            unset($v['entication_field']);
            $longlat = $longlatClass->baiduToGcj02($v['lat'],$v['long']);
            $v['long'] = $longlat['lng'];
            $v['lat'] = $longlat['lat'];
            $qrcode_cate = D('Wisdom_qrcode_cate')->where(array('id'=>$v['cate_id']))->find();
            $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid'],'cate_id'=>$v['cate_id']))->find();
            if($qrcode_person['record_type'] == 1){

                $where['qrcode_id'] = $v['id'];
                $where['cate_id'] = $v['cate_id'];
                $dates = date('Y-m-d',time());
                $start_time = strtotime($dates.' '.$qrcode_person['start_time']);
                $end_time =strtotime($dates.' '.$qrcode_person['end_time']);
                $where['add_time'] = array('between',array($start_time,$end_time));
                $record_log_count = M('Wisdom_qrcode_record_log')->where($where)->count();
                $record_log_counts += $record_log_count;
                if($record_log_count){
                    $v['desc'] = '已记录';
                    $v['status'] = 1;
                    $count = $qrcode_count-$record_log_count;
                    if($count > 0){
//                        $qrcode_uncount = $count;
                        $qrcode_uncount = 0;
                    }else{
                        $qrcode_uncount = $qrcode_count;
                    }
                    //当任务有巡检记录时，待完成数量减1
                    $count1=$count1-1;
                    $qrcode_uncount = $count1;
                }else{
                    $v['desc'] = '待完成';
                    $v['status'] = 2;
                    $qrcode_uncount = ($qrcode_count-$record_log_counts);
                    //当任务没有巡检记录时，待完成数量保持不变
                    $qrcode_uncount = $count1;
                }
            }elseif($qrcode_person['record_type'] == 2){
                $where['qrcode_id'] = $v['id'];
                $where['cate_id'] = $v['cate_id'];
                $record_time = explode(',',$qrcode_person['record_time']);
                $dates = date('w',time());
                if(in_array($dates,$record_time)){
                    $dates = date('Y-m-d',time());
                    $start_time = strtotime($dates.' '.$qrcode_person['start_time']);
                    $end_time =strtotime($dates.' '.$qrcode_person['end_time']);
                    $where['add_time'] = array('between',array($start_time,$end_time));
                    $record_log_count = M('Wisdom_qrcode_record_log')->where($where)->count();
                    if($record_log_count){
                        if($record_log_count <= 0){
                            $v['desc'] = '待完成';
                            $v['status'] = 2;
                            $qrcode_uncount += 0;
                        }else{
                            $v['desc'] = '已记录';
                            $v['status'] = 1;

                            $count = $qrcode_count-$record_log_count;
                            if($count > 0){
                                $qrcode_uncount += $count;
                            }else{
                                $qrcode_uncount += $qrcode_count;
                            }
                        }
                    }else{
                        $v['desc'] = '待完成';
                        $v['status'] = 2;
                        $qrcode_uncount += 0;
                    }
                }else{
                    $v['desc'] = '待完成';
                    $v['status'] = 2;
                    $qrcode_uncount += 0;

                }
            }elseif($qrcode_person['record_type'] == 3){
                $where['qrcode_id'] = $v['id'];
                $where['cate_id'] = $v['cate_id'];
                $record_time = explode(',',$qrcode_person['record_time']);
                $dates = date('d',time());
                if(in_array($dates,$record_time)){
                    $dates = date('Y-m-d',time());
                    $start_time = strtotime($dates.' '.$qrcode_person['start_time']);
                    $end_time =strtotime($dates.' '.$qrcode_person['end_time']);
                    $where['add_time'] = array('between',array($start_time,$end_time));
                    $record_log_count = M('Wisdom_qrcode_record_log')->where($where)->count();
                    if($record_log_count){
                        if($record_log_count <= 0){
                            $v['desc'] = '待完成';
                            $v['status'] = 2;
                            $qrcode_uncount += 0;
                        }else{
                            $v['desc'] = '已记录';
                            $v['status'] = 1;

                            $count = $qrcode_count-$record_log_count;
                            if($count > 0){
                                $qrcode_uncount += $count;
                            }else{
                                $qrcode_uncount += $qrcode_count;
                            }
                        }
                    }else{
                        $v['desc'] = '待完成';
                        $v['status'] = 2;
                        $qrcode_uncount += 0;

                    }
                }else{
                    $v['desc'] = '待完成';
                    $v['status'] = 2;
                    $qrcode_uncount += 0;

                }
            }
            unset($v['id']);
        }

        $arr['qrcode_list'] = $qrcode_list;
        $arr['qrcode_count'] = $qrcode_count;
        $arr['qrcode_uncount'] = $qrcode_uncount;
        $this->returnCode(0, $arr);
    }
    //经纬度算距离
    public function GetDistance($lat1, $lng1, $lat2, $lng2, $len_type = 1, $decimal = 2){
        $EARTH_RADIUS = 6378.137;//地球半径
        $PI = 3.1415926;

        $radLat1 = $lat1 * $PI / 180.0;
        $radLat2 = $lat2 * $PI / 180.0;
        $a = $radLat1 - $radLat2;
        $b = ($lng1 * $PI / 180.0) - ($lng2 * $PI / 180.0);
        $s = 2 * asin(sqrt(pow(sin($a/2),2) + cos($radLat1) * cos($radLat2) * pow(sin($b/2),2)));
        $s = $s * $EARTH_RADIUS;
        $s = round($s * 1000);

        if ($len_type > 1){
            $s /= 1000;
        }
        return round($s, $decimal);
    }
    //设备详情
    public function equipment_info()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $map_type = I('map_type',0);//是否从地图进
        $arr = [];

        $qrcode_id = I('qrcode_id');
        if(empty($qrcode_id)){
            $this->returnCode('20090237');
        }
        //2020/8/10 新增 start
        $lat = I('lat',0);
        $lng = I('lng',0);
        fdump_api($lat,'distance',1);
        fdump_api($lng,'distance',1);
        if(empty($lat) || empty($lng)){
            $this->returnCode('20200002');
        }
        $field = 'round( ACOS(SIN(('.$lat.' * 3.1415) / 180 ) *SIN((q.lat * 3.1415) / 180 ) +COS(('.$lat.' * 3.1415) / 180 ) * COS((q.lat * 3.1415) / 180 ) *COS(('.$lng.' * 3.1415) / 180 - (q.long * 3.1415) / 180 ) ) * 6380,2) as distance';
        $wisdom_qrcode = M('Wisdom_qrcode')->alias('q')->where(array('id'=>$qrcode_id))->field($field.',q.*')->find();
        $distances = $this->getDistance($lat,$lng,$wisdom_qrcode['lat'],$wisdom_qrcode['long']);
        $distance = M('Wisdom_qrcode_cate')->where(['id'=>$wisdom_qrcode['cate_id']])->getField('distance');
        $wisdom_qrcode['qr_distance'] = $distance;
        if(($distances > $distance && $distance != 0)){
            $res['code'] = '-1';
            $this->returnCode(1,[],'您超出了工作范围');
        }


        //下  暂不用（注释）
        //$wisdom_qrcode = M('Wisdom_qrcode')->where(array('id'=>$qrcode_id))->find();
        //2020/8/10  end

        if(empty($wisdom_qrcode)){
            $this->returnCode('20090055');
        }
        if($map_type == 1){
            //增加工作人员判断
            $village_id = I('village_id', '');
            if (empty($village_id)) {
                $this->returnCode('30000001');
            }
            $village_user_bind['village_id'] = $village_id;
            $village_user_bind['type'] = 4;
            $village_user_bind['uid'] = $this->_uid;
            $village_user_bind['status'] = ['not in', [3,4]];
            $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
            if(empty($bind_info)){
                $this->returnCode('20120052');
            }
            $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
            if(empty($house_worker)){
                $this->returnCode('20120052');
            }
            $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid'],'cate_id'=>$wisdom_qrcode['cate_id']))->find();
            if($qrcode_person){
                if($qrcode_person['status'] == 0){
                    $arr['map_type'] = 0;
                }else{
                    $arr['map_type'] = 1;
                }
            } else {
                $arr['map_type'] = 1;
            }
        }else{
            //增加工作人员判断
            $village_id = I('village_id', '');
            if (empty($village_id)) {
                $this->returnCode('30000001');
            }
            $village_user_bind['village_id'] = $village_id;
            $village_user_bind['type'] = 4;
            $village_user_bind['uid'] = $this->_uid;
            $village_user_bind['status'] = ['not in', [3,4]];
            $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();

            $qrcode_person = [];
            if($bind_info){
                $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
                if($house_worker){
                    $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid'],'cate_id'=>$wisdom_qrcode['cate_id']))->find();
                }
            }
            if($qrcode_person){
                if($qrcode_person['status'] == 0){
                    $arr['map_type'] = 0;
                }else{
                    $arr['map_type'] = 1;
                }
            }else{
                //是用户
                $arr['map_type'] = 0;
            }
        }

        $wisdom_qrcode['image_path'] = file_domain().$wisdom_qrcode['image_path'];
        $wisdom_qrcode['add_time'] = date('Y-m-d',$wisdom_qrcode['add_time']);

        $wisdom_qrcode['entication_field'] = $wisdom_qrcode['entication_field']?unserialize($wisdom_qrcode['entication_field']):[];
        $cate_id = $wisdom_qrcode['cate_id'];
        $dataList = M('Wisdom_qrcode_field_cate')->where(array('cate_id'=>$cate_id))->select();
        if($dataList){
            foreach($dataList as $k=>&$v){
                unset($v['add_time']);
                unset($v['sort']);
                $v['field_cate_test'] = M('Wisdom_qrcode_cate_field_cate_config')->where(array('field_cate_id'=>$v['id']))->select();
                foreach($v['field_cate_test'] as &$v9){
                    unset($v9['acid']);
                    unset($v9['add_time']);
                    unset($v9['field_cate_id']);
                    unset($v9['field_sort']);
                    if($v9['type'] == 2){
                        $v9['value_test'] = file_domain().$wisdom_qrcode['entication_field'][$v9['key']]['value'][0];
                    }else{
                        $v9['value_test'] = $wisdom_qrcode['entication_field'][$v9['key']]['value'][0];
                    }
                }
            }
        }

        //unset($wisdom_qrcode['entication_field']);

        $arr['wisdom_qrcode'] = $wisdom_qrcode;
        $arr['qrcode_list'] = $dataList;
        $arr['code'] = '0';
        $this->returnCode(0, $arr);
    }

    //记录详情==>页面==>数据添加
    public function add_record_info()
    {
        $qrcode_id = I('qrcode_id');
        if(empty($qrcode_id)){
            $this->returnCode('20090237');
        }
        $qrcode = D('Wisdom_qrcode')->where(array('id'=>$qrcode_id))->find();
        if(empty($qrcode)){
            $this->returnCode('20090055');
        }
        $cate_id = $qrcode['cate_id'];
        $dataList = M('wisdom_qrcode_record_cate')->where(array('cate_id'=>$cate_id,'status'=>1))->select();
        if($dataList){
            foreach($dataList as $k=>&$v){

                $record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where(array('record_cate_id'=>$v['id']))->order('sort desc,acid desc')->select();
                if($record_cate_field_config){
                    foreach($record_cate_field_config as $k1=>&$v1){
                        $v1['value'] = '';

                        if($v1['type'] == 3){
                            $v1['use_field'] = explode(',',$v1['use_field']);
                        }else{
                            $v1['use_field'] = [];
                        }
                        unset($v1['acid']);

                        unset($v1['add_time']);
                        unset($v1['record_cate_id']);
//                        unset($v1['use_field']);
                        unset($v1['sort']);
                    }
                    $v['record_cate_field_config'] = $record_cate_field_config;
                }
                unset($v['id']);
                unset($v['add_time']);
                unset($v['sort']);
                unset($v['status']);
                unset($v['cate_id']);
            }
        }

        $arr = [];
        $arr['cate_id'] = $qrcode['cate_id'];
        $arr['task_list'] = $dataList;

        $this->returnCode(0, $arr);
    }

    public function qrcode_image()
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => '上传的文件超过了 php.ini 中 upload_max_filesize 选项限制的值',
            UPLOAD_ERR_FORM_SIZE => '上传文件的大小超过了 HTML 表单中 MAX_FILE_SIZE 选项指定的值',
            UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败'
        ];
        if ($_FILES['imgFile']['error'] === UPLOAD_ERR_OK) {
            $image = D('Image')->handle(0, 'qrcode', 2, array('size' => 10), false);
            if ($image['error']) {
                $this->returnCode(1001, [], $image['message']);
            } else {
                $imageUrl = replace_file_domain($image['url']['imgFile']);
                $imageUrl_path = $image['url']['imgFile'];
                //$imageUrl = thumb_img($imageUrl, 1500, 1500);
                $size = 90;
                $datePath = "/upload/qrcode/".date("Ymd")."/";
                $upload_dir = ".".$datePath;
                if(!is_dir($upload_dir)){
                    mkdir($upload_dir, 0777, true);
                }
                $path = $datePath.uniqid('', true) . '.png';
                $savePath = $_SERVER['DOCUMENT_ROOT'] . $path;
                $img_url = $_SERVER['DOCUMENT_ROOT'].$image['url']['imgFile'];
                $phone_model = I('phone_model','');
                /*if(strpos($phone_model,'-AN00') == false){
                    $image = imagecreatefromstring(file_get_contents($img_url));
                    $image = imagerotate($image, -90, 0);
                    imagejpeg($image, $img_url, 100);
                    imagedestroy($image);
                }*/
                if (function_exists('exif_read_data') && function_exists('imagecreatefromstring') && function_exists('imagerotate')) {
                    // 处理图片旋转问题
                    $image = imagecreatefromstring(file_get_contents($img_url));
                    $exif = exif_read_data($img_url);
                    if (!empty($exif['Orientation'])) {
                        switch ($exif['Orientation']) {
                            case 8:
                                $image = imagerotate($image, 90, 0);
                                break;
                            case 3:
                                $image = imagerotate($image, 180, 0);
                                break;
                            case 6:
                                $image = imagerotate($image, -90, 0);
                                break;
                        }
                        imagejpeg($image, $img_url, 100);
                        imagedestroy($image);
                    }
                }

                $config = [
                    [
                        'file_path' => $img_url,
                        'main' => ['font' => '', 'size' => $size, 'color' => '#FF7B23', 'locate' => 9, 'offset' => [-30, -10]],
                    ]
                ];
                $thisConfig = $config[0];
                $image = ImageQrModel::open($thisConfig['file_path']);
                $imgwidth=$image->width();
                if($imgwidth>0 && $imgwidth<=400){
                    $thisConfig['main']['size']=30;
                }else if($imgwidth>400 && $imgwidth<=600){
                    $thisConfig['main']['size']=40;
                }else if($imgwidth>600 && $imgwidth<=800){
                    $thisConfig['main']['size']=50;
                }else if($imgwidth>800 && $imgwidth<=1000){
                    $thisConfig['main']['size']=60;
                }else if($imgwidth>1000 && $imgwidth<=1200){
                    $thisConfig['main']['size']=70;
                }else if($imgwidth>1200 && $imgwidth<=1400){
                    $thisConfig['main']['size']=80;
                }
                fdump_api([$image,$thisConfig['file_path']],'1227-7',1);
                $image->text(date("Y-m-d H:i:s"), $thisConfig['main']['font'], $thisConfig['main']['size'], $thisConfig['main']['color'], $thisConfig['main']['locate'], $thisConfig['main']['offset'])
                    ->save($savePath);
                if (true) {
                    $file_handle = new file_handle();
                    $file_handle->upload('.'.$path);
                    $imageUrl_path = replace_file_domain($path);
                    $imageUrl = $path;
                }
                $this->returnCode(0, ['url' => thumb_img($imageUrl, 200, 200, 'fill'),'imageUrl_path'=>$imageUrl_path, 'imageUrl'=>replace_file_domain($imageUrl) ]);
            }
        } else {
            $this->returnCode(1001, [], isset($errors[$_FILES['imgFile']['error']]) ? $errors[$_FILES['imgFile']['error']] : '上传失败');
        }
    }

    //添加记录
    public function add_record()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        //增加工作人员判断
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }
        $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid']))->find();
        if(empty($qrcode_person)){
            $this->returnCode('20090239');
        }
        if($qrcode_person['status'] != 1){
            $this->returnCode('20090231');
        }
        $cate_id = I('cate_id');
        if(empty($cate_id)){
            $this->returnCode('20090240');
        }

        $qrcode_id = I('qrcode_id');
        if(empty($qrcode_id)){
            $this->returnCode('20090237');
        }
        $data['village_id'] = $village_id;
        $data['cate_id'] = $cate_id;
        $data['qrcode_id'] = $qrcode_id;
        $data['uid'] = $house_worker['wid'];
        $data['add_time'] = time();
        unset($_POST['cate_id']);
        unset($_POST['village_id']);
        unset($_POST['qrcode_id']);
        unset($_POST['ticket']);
        unset($_POST['now_lang']);
        unset($_POST['wxapp_type']);
        unset($_POST['app_type']);
        unset($_POST['Device-Id']);
        unset($_POST['app_version']);
        unset($_POST['now_city']);
        unset($_POST['now_area']);
        foreach($_POST as $k=>$v){
            if($v['record_cate_field_config']){
                foreach($v['record_cate_field_config'] as $k1=>$v1){
                    if($v1['value'] == '' && $v1['is_must'] == 1){
                        $this->returnCodeOk($v1['title'].'为必填项!');
                    }
                }
            }
        }
        $data['entication_field'] = serialize($_POST);

        $insert_id = M('Wisdom_qrcode_record_log')->data($data)->add();
        if($insert_id){
            //todo 同步写入工单及时率
            $param=[
                'qrcode_person'=>$qrcode_person,
                'log'=>$data,
                'village_id'=>$village_id,
                'uid'=>$house_worker['wid'],
                'group_id'=>$house_worker['department_id'],
                'worker_id'=>$house_worker['wid'],
                'order_id'=>$cate_id
            ];
            D('Wisdom_qrcode_cate')->addOrderTimely($param);
            $this->returnCodeOk(L_('添加记录成功!'));
        }else{
            $this->returnCodeOk(L_('添加记录失败,请重试!'));
        }

    }

    //添加qrcode类别
    public function qrcode_cate()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }
        $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid']))->select();
        $cate = [];
        foreach($qrcode_person as $k=>$v){
            $cate[] = $v['cate_id'];
        }
        $cate['village_id'] = $village_id;
        $dataList = D('Wisdom_qrcode_cate')->where($cate)->select();
        $cate_list = [];
        foreach($dataList as $k=>$value){
            $list['cate_name'] =$value['cate_name'];
            $list['cate_id'] =$value['id'];
            $list['village_id'] =$value['village_id'];
            $cate_list[] = $list;
        }
        $arr = [];
        $test_cate_list = array(
            'cate_name'=>'全部',
            'cate_id'=>'',
            'village_id' =>''
        );
        array_unshift($cate_list,$test_cate_list);
        $arr['cate_list'] = $cate_list;
        $this->returnCode(0, $arr);
    }

    //用户查看记录
    public function get_record_info()
    {
        $qrcode_id = I('qrcode_id');
        if(empty($qrcode_id)){
            $this->returnCode('20090237');
        }

        $aPage = I('page',1);
        $record_log_list = M('Wisdom_qrcode_record_log')->where(array('qrcode_id'=>$qrcode_id))->order('id desc')->page($aPage,10)->select();
        $record_log_count = M('Wisdom_qrcode_record_log')->where(array('qrcode_id'=>$qrcode_id))->count();
        foreach($record_log_list as $k=>&$v){
            $qrcode_cate = D('Wisdom_qrcode_cate')->where(array('id'=>$v['cate_id']))->find();
            $v['cate_name'] = $qrcode_cate['cate_name'];
            $qrcode = D('Wisdom_qrcode')->where(array('id'=>$v['qrcode_id']))->find();
            $v['qrcode_name'] = $qrcode['name'];
            $v['add_time'] = date('Y-m-d H:i:s',$v['add_time']);
//            $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$v['uid'],'cate_id'=>$v['cate_id']))->find();
            $worker_name = D('House_worker')->where(array(
                'wid'=>$v['uid'],
                'village_id'=>$qrcode_cate['village_id'],
                'del' => 0
            ))->getField('name');
            $v['worker_name'] = $worker_name;
            if($v['entication_field']){
                $entication_field = unserialize($v['entication_field']);
                $v['entication_field'] = $entication_field['test'];
                foreach($v['entication_field'] as $k1=>&$v1){

                    if($v1['record_cate_field_config']){
                        foreach($v1['record_cate_field_config'] as $kk=>&$vv){
                            if($vv['type'] == 2 && $vv['value']){
                                if (is_array($vv['value'])) {
                                    foreach ($vv['value'] as $im1) {
                                        $vv['image_value'][] = replace_file_domain($im1);
                                    }
                                } else {
                                    $vv['image_value'][] = replace_file_domain($vv['value']);
                                }
                            }
                        }
                    }
                }
            }else{
                $v['entication_field'] = [];
            }

//            if($v['entication_field']){
//                $v['entication_field'] = unserialize($v['entication_field']);
//                $qrcode_record_cate = M('Wisdom_qrcode_record_cate')->where(array('cate_id'=>$v['cate_id']))->select();
//                foreach($qrcode_record_cate as $k1=>&$v1){
//
//                    unset($v1['add_time']);
//                    unset($v1['sort']);
//                    $v1['field_cate_test'] = M('Wisdom_qrcode_record_cate_field_config')->where(array('record_cate_id'=>$v1['id']))->select();
//                    foreach($v['field_cate_test'] as &$v9){
//                        unset($v9['acid']);
//                        unset($v9['add_time']);
//                        unset($v9['record_cate_id']);
//                        unset($v9['sort']);
//                        if($v9['type'] == 2){
//                            $v9['value_test'] = file_domain().$v['entication_field'][$v9['key']]['value'][0];
//                        }else{
//                            $v9['value_test'] = $v['entication_field'][$v9['key']]['value'][0];
//                        }
//                    }
//                }
//            }else{
//                $v1['value_test'] = '';
//            }
            // $v['entication_field'] = $qrcode_record_cate;

        }
        $arr = [];

        $arr['record_log_list'] = $record_log_list;
        $arr['record_log_count'] = $record_log_count;
        $this->returnCode(0, $arr);
    }


    //工作人员查看记录
    public function get_record_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        //增加工作人员判断
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }
        $where = [];
        $where['uid'] = $house_worker['wid'];
        $add_time = I('add_time');
        if($add_time){
            $start_time = strtotime($add_time.'00:00:00');
            $end_time = strtotime($add_time.'23:59:59');
            $where['add_time'] = array('between',array($start_time,$end_time));
        }

        $cate_id = I('cate_id');
        if(!empty($cate_id)){
            $where['cate_id'] = $cate_id;
        }
        $aPage = I('page',1);

        $record_log_list = M('Wisdom_qrcode_record_log')->where($where)->page($aPage,10)->order('id desc')->select();
        //var_dump(unserialize($record_log_list[0]['entication_field']));
        $record_log_count = M('Wisdom_qrcode_record_log')->where($where)->count();
        foreach($record_log_list as $k=>&$v){
            $qrcode_cate = D('Wisdom_qrcode_cate')->where(array('id'=>$v['cate_id']))->find();
            $v['cate_name'] = $qrcode_cate['cate_name'];
            $qrcode = D('Wisdom_qrcode')->where(array('id'=>$v['qrcode_id']))->find();
            $v['qrcode_name'] = $qrcode['name'];
            $v['add_time'] = date('Y-m-d H:i:s',$v['add_time']);
            $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$v['uid'],'cate_id'=>$v['cate_id']))->find();
//            $hosue_worker = D('House_worker')->where(array('phone'=>$qrcode_person['user_phone'],'village_id'=>$qrcode_cate['village_id']))->find();

            $worker_name = D('House_worker')->where(array(
                'wid'=>$v['uid'],
                'village_id'=>$qrcode_cate['village_id'],
                'del' => 0
            ))->getField('name');
            $v['worker_name'] = $worker_name;
            if($v['entication_field']){
                $entication_field = unserialize($v['entication_field']);
                $v['entication_field'] = $entication_field['test'];
                foreach($v['entication_field'] as $k1=>&$v1){

                    if($v1['record_cate_field_config']){
                        foreach($v1['record_cate_field_config'] as $kk=>&$vv){
                            unset($vv['key']);
                            unset($vv['use_field']);
                            unset($vv['aricle_title']);
                            unset($vv['num']);
                            if($vv['type'] == 2){
                                if (is_array($vv['value'])) {
                                    foreach ($vv['value'] as $im1) {
                                        $vv['image_value'][] = replace_file_domain($im1);
                                    }
                                } else {
                                    $vv['image_value'][] = replace_file_domain($vv['value']);
                                }
                            }else{
                                $vv['image_value'] = [];
                            }
                        }
                    }
                }
            }else{
                $v['entication_field'] = [];
            }

//            if($v['entication_field']){
//                $v['entication_field'] = unserialize($v['entication_field']);
//                $qrcode_record_cate = M('Wisdom_qrcode_record_cate')->where(array('cate_id'=>$v['cate_id']))->select();
//                foreach($qrcode_record_cate as $k1=>&$v1){
//                    unset($v1['add_time']);
//                    unset($v1['sort']);
//                    $v1['field_cate_test'] = M('Wisdom_qrcode_record_cate_field_config')->where(array('record_cate_id'=>$v1['id']))->select();
//                    foreach($v['field_cate_test'] as &$v9){
//                        unset($v9['acid']);
//                        unset($v9['add_time']);
//                        unset($v9['record_cate_id']);
//                        unset($v9['sort']);
//                        if($v9['type'] == 2){
//                            $v9['value_test'] = file_domain().$v['entication_field'][$v9['key']]['value'][0];
//                        }else{
//                            $v9['value_test'] = $v['entication_field'][$v9['key']]['value'][0];
//                        }
//                    }
//                }
//            }else{
//                $v1['value_test'] = '';
//            }
//            $v['entication_field'] = $qrcode_record_cate;

        }
        $arr = [];

        $arr['record_log_list'] = $record_log_list;
        $arr['record_log_count'] = $record_log_count;
        $this->returnCode(0, $arr);

    }



    //移动抄表(房间列表)
    public function village_room_list(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $floor_id = I('floor_id');
        if(!$floor_id){
            $this->returnCode('20090171');
        }
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        $arr = [];
        //查询单元信息 小区信息
        $find_village_floor = $database_house_village_floor->get_unit_find($floor_id , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_floor['village_id'] , 'village_name,village_address');
        $find_info = array(
            'village_name'    =>  $find_village['village_name'],
            'village_address' =>  $find_village['village_address'],
            'floor_name'      =>  $find_village_floor['floor_name'],
            'floor_layer'     =>  $find_village_floor['floor_layer'],
            'village_id'     =>  $find_village_floor['village_id']
        );
        $arr['find_info'] = $find_info;

        $vacancy_where['floor_id'] = $floor_id;
        $vacancy_where['uid'] = array('neq',0);

        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room($vacancy_where , true , 'pigcms_id asc' , 9999999);
        $vacancy_list = $vacancy_list['result']['list'];
        $dataList = [];
        if($vacancy_list){
            $total_page = count($vacancy_list);
        }else{
            $total_page = 0;
        }
        foreach($vacancy_list as $k=>$v){
            $list['page'] = $k+1;
            $list['room_id'] = $v['pigcms_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['village_id'] = $v['village_id'];
            $list['layer'] = $v['layer'];
            $list['room'] = $v['room'];
            $list['pigcms_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['layer'] . '#'.$v['room'];

            //类别
            $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$find_village_floor['village_id'],'status'=>1))->select();
            if(empty($read_person)){
                $this->returnCode('20090243');
            }
            foreach($read_person as $k1=>$v1){
                $read_persons[] = $v1['cate_id'];
            }
            $wheres['id'] = array('in',$read_persons);

            $water = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'水费'))->where($wheres)->find();
            $electric = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'电费'))->where($wheres)->find();
            $gas = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'燃气费'))->where($wheres)->find();


            $water_data['village_id'] = $electric_data['village_id'] = $gas_data['village_id'] = $v['village_id'];
            $water_data['floor_id'] =$electric_data['floor_id'] =$gas_data['floor_id'] = $v['floor_id'];
            $water_data['room_id']=$electric_data['room_id']=$gas_data['room_id'] = $v['pigcms_id'];

            $water_data['cate_id'] = $water['id'];
            $electric_data['cate_id'] = $electric['id'];
            $gas_data['cate_id'] = $gas['id'];

            $water_record = M('Meter_read_record')->where($water_data)->order('id desc')->find();
            $electric_record = M('Meter_read_record')->where($electric_data)->order('id desc')->find();
            $gas_record = M('Meter_read_record')->where($gas_data)->order('id desc')->find();
            if($water_record && $electric_record && $gas_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){

                    if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){

                        if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                            $list['status'] = 2;
                            $list['statusDesc'] = '已抄完';
                        }else{
                            $list['status'] = 1;
                            $list['statusDesc'] = '未抄完';
                        }
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }

            }else{
                $list['status'] = 1;
                $list['statusDesc'] = '未抄完';
            }


            $dataList[] = $list;
        }
        $arr['vacancy_list'] = $dataList;
        $arr['total_page'] = $total_page;
        $this->returnCode(0, $arr);
    }


    //移动抄表(房间列表)
    public function village_room_new_list(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $layer_id = I('layer_id');
        if(!$layer_id){
            $this->returnCodeError('楼号不存在');
        }
        $layer = M('House_village_layer')->where(array('id'=>$layer_id))->find();
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        $arr = [];
        //查询单元信息 小区信息
        $find_village_floor = $database_house_village_floor->get_unit_find($layer['floor_id'] , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_floor['village_id'] , 'village_name,village_address');
        $find_info = array(
            'village_name'    =>  $find_village['village_name'],
            'village_address' =>  $find_village['village_address'],
            'floor_name'      =>  $find_village_floor['floor_name'],
            'floor_layer'     =>  $find_village_floor['floor_layer'],
            'village_id'     =>  $find_village_floor['village_id']
        );
        $arr['find_info'] = $find_info;

        $vacancy_where['layer_id'] = $layer_id;
        $vacancy_where['uid'] = array('neq',0);

        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room($vacancy_where , true , 'pigcms_id asc' , 9999999);
        $vacancy_list = $vacancy_list['result']['list'];
        $dataList = [];
        if($vacancy_list){
            $total_page = count($vacancy_list);
        }else{
            $total_page = 0;
        }
        foreach($vacancy_list as $k=>$v){
            $list['page'] = $k+1;
            $list['room_id'] = $v['pigcms_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['village_id'] = $v['village_id'];
            $list['layer'] = $v['layer'];
            $list['layer_id'] = $v['layer_id'];
            $list['room'] = $v['room'];
            $list['pigcms_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['room'];

            //类别
            $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$find_village_floor['village_id'],'status'=>1))->select();
            if(empty($read_person)){
                $this->returnCode('20090243');
            }
            foreach($read_person as $k1=>$v1){
                $read_persons[] = $v1['cate_id'];
            }
            $wheres['id'] = array('in',$read_persons);

            $water = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'水费'))->where($wheres)->find();
            $electric = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'电费'))->where($wheres)->find();
            $gas = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'燃气费'))->where($wheres)->find();


            $water_data['village_id'] = $electric_data['village_id'] = $gas_data['village_id'] = $v['village_id'];
            $water_data['floor_id'] =$electric_data['floor_id'] =$gas_data['floor_id'] = $v['floor_id'];
            $water_data['room_id']=$electric_data['room_id']=$gas_data['room_id'] = $v['pigcms_id'];

            $water_data['cate_id'] = $water['id'];
            $electric_data['cate_id'] = $electric['id'];
            $gas_data['cate_id'] = $gas['id'];

            $water_record = M('Meter_read_record')->where($water_data)->order('id desc')->find();//水
            $electric_record = M('Meter_read_record')->where($electric_data)->order('id desc')->find();//点
            $gas_record = M('Meter_read_record')->where($gas_data)->order('id desc')->find();//燃
            if($water_record && $electric_record && $gas_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){

                    if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){

                        if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                            $list['status'] = 2;
                            $list['statusDesc'] = '已抄完';
                        }else{
                            $list['status'] = 1;
                            $list['statusDesc'] = '未抄完';
                        }
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }

            }elseif($water_record && $electric_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){
                    if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){
                        $list['status'] = 2;
                        $list['statusDesc'] = '已抄完';
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($water_record && $gas_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){
                    if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                        $list['status'] = 2;
                        $list['statusDesc'] = '已抄完';
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($gas_record && $electric_record){
                if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){
                    if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                        $list['status'] = 2;
                        $list['statusDesc'] = '已抄完';
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($water_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){
                    $list['status'] = 2;
                    $list['statusDesc'] = '已抄完';
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($electric_record){
                if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){
                    $list['status'] = 2;
                    $list['statusDesc'] = '已抄完';
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($gas_record){
                if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                    $list['status'] = 2;
                    $list['statusDesc'] = '已抄完';
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }else{
                $list['status'] = 1;
                $list['statusDesc'] = '未抄完';
            }


            $dataList[] = $list;
        }
        $arr['vacancy_list'] = $dataList;
        $arr['total_page'] = $total_page;
        $this->returnCode(0, $arr);
    }


    public function village_room_select_list(){
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $floor_id = I('floor_id');
        if(!$floor_id){
            $this->returnCode('20090171');
        }
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $aPage = I('page');
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        $arr = [];
        //查询单元信息 小区信息
        $find_village_floor = $database_house_village_floor->get_unit_find($floor_id , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_floor['village_id'] , 'village_name,village_address');
        $find_info = array(
            'village_name'    =>  $find_village['village_name'],
            'village_address' =>  $find_village['village_address'],
            'floor_name'      =>  $find_village_floor['floor_name'],
            'floor_layer'     =>  $find_village_floor['floor_layer'],
            'village_id'     =>  $find_village_floor['village_id']
        );
        $arr['find_info'] = $find_info;

        $vacancy_where['floor_id'] = $floor_id;

        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room($vacancy_where , true , 'pigcms_id asc' , $aPage);
        $vacancy_list = $vacancy_list['result']['list'];
        $dataList = [];
        foreach($vacancy_list as $k=>$v){
            $list['room_id'] = $v['pigcms_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['village_id'] = $v['village_id'];
            $list['layer'] = $v['layer'];
            $list['room'] = $v['room'];
            $list['pigcms_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['layer'] . '#'.$v['room'];

            //类别
            $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$find_village_floor['village_id'],'status'=>1))->select();
            if(empty($read_person)){
                $this->returnCode('20090243');
            }
            foreach($read_person as $k1=>$v1){
                $read_persons[] = $v1['cate_id'];
            }
            $wheres['id'] = array('in',$read_persons);

            $water = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'水费'))->where($wheres)->find();
            $electric = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'电费'))->where($wheres)->find();
            $gas = M('Meter_read_cate')->where(array('village_id'=>$v['village_id'],'cate_name'=>'燃气费'))->where($wheres)->find();


            $water_data['village_id'] = $electric_data['village_id'] = $gas_data['village_id'] = $v['village_id'];
            $water_data['floor_id'] =$electric_data['floor_id'] =$gas_data['floor_id'] = $v['floor_id'];
            $water_data['room_id']=$electric_data['room_id']=$gas_data['room_id'] = $v['pigcms_id'];

            $water_data['cate_id'] = $water['id'];
            $electric_data['cate_id'] = $electric['id'];
            $gas_data['cate_id'] = $gas['id'];

            $water_record = M('Meter_read_record')->where($water_data)->order('id desc')->find();
            $electric_record = M('Meter_read_record')->where($electric_data)->order('id desc')->find();
            $gas_record = M('Meter_read_record')->where($gas_data)->order('id desc')->find();
            if($water_record && $electric_record && $gas_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){

                    if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){

                        if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                            $list['status'] = 2;
                            $list['statusDesc'] = '已抄完';
                        }else{
                            $list['status'] = 1;
                            $list['statusDesc'] = '未抄完';
                        }
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }

            }elseif($water_record && $electric_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){
                    if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){
                        $list['status'] = 2;
                        $list['statusDesc'] = '已抄完';
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($water_record && $gas_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){
                    if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                        $list['status'] = 2;
                        $list['statusDesc'] = '已抄完';
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }elseif($gas_record && $electric_record){
                if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){
                    if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                        $list['status'] = 2;
                        $list['statusDesc'] = '已抄完';
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }
            }else{
                $list['status'] = 1;
                $list['statusDesc'] = '未抄完';
            }


            $dataList[] = $list;
        }
        $arr['vacancy_list'] = $dataList;
        $this->returnCode(0, $arr);
    }

    public function room_info_project()
    {
        $aPage = I('page');
        if(empty($aPage)){
            $this->returnCodeError('分页参数必须穿');
        }
        $floor_id = I('floor_id');
        if(empty($floor_id)){
            $this->returnCodeError('单元id必须存在');
        }
        $arr = [];
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $vacancy_where['floor_id'] = $floor_id;
        $vacancy_where['uid'] = array('neq',0);
        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room($vacancy_where , true , 'pigcms_id asc' , 9999999);
        $vacancy_list = $vacancy_list['result']['list'];

        if($vacancy_list){
            $total_page = count($vacancy_list);
        }else{
            $total_page = 0;
        }
        $vacancy_arr = [];
        foreach($vacancy_list as $k=>$v) {
            $list['page'] = $k + 1;
            $list['room_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['layer'] . '#'.$v['room'];
            $vacancy_arr[] = $list;
        }
        if($vacancy_arr){
            foreach($vacancy_arr as $k=>$v){
                if($v['page'] == $aPage){
                    $pigcms_id = $v['room_id'];
                }

                if($v['page'] == ($aPage-1)){
                    $arr['start_room_info'] = $v['room_info'];
                }else{
                    $arr['start_room_info'] = '';
                }
                if($v['page'] == ($aPage+1)){
                    $arr['last_room_info'] = $v['room_info'];
                }else{
                    $arr['last_room_info'] = '';
                }
            }
        }
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_vacancy = D('House_village_user_vacancy');

        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        //$pigcms_id = I('pigcms_id');//房间id

        $bind_where['pigcms_id'] = $pigcms_id;
//查询 房间信息 单元信息 小区信息
        $find_village_room = $database_house_village_user_vacancy->get_find_room_info($pigcms_id , "pigcms_id,uid,name,phone,floor_id,village_id,layer,room,housesize");
        $find_village_floor = $database_house_village_floor->get_unit_find($find_village_room['floor_id'] , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_room['village_id'] , 'village_name,village_address');
        $find_info = array(
            'room_id'         =>  $find_village_room['pigcms_id'],//房间id
            'user_name'         =>  $find_village_room['name'],//业主名称
            'user_phone'         =>  $find_village_room['phone'],//业主联系方式
            'vacancy_layer'         =>  $find_village_room['layer'],
            'vacancy_floor_id'      =>  $find_village_room['floor_id'],
            'vacancy_room'          =>  $find_village_room['room'],
            'vacancy_housesize'          =>  $find_village_room['housesize'],
            'village_name'          =>  $find_village['village_name'],
            'village_address'       =>  $find_village['village_address'],
            'floor_name'            =>  $find_village_floor['floor_name'],
            'floor_layer'           =>  $find_village_floor['floor_layer'],
            'village_id'            =>  $find_village_floor['village_id'],
            'room_address' => $find_village['village_name'].' '.$find_village_floor['floor_layer'].$find_village_floor['floor_name'].$find_village_room['layer'].'#'.$find_village_room['room']
        );
        $arr['find_info'] = $find_info;


        $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$find_village_floor['village_id'],'status'=>1))->select();
        if(empty($read_person)){
            $this->returnCode('20090243');
        }
        foreach($read_person as $k=>$v){
            $read_persons[] = $v['cate_id'];
        }
        $where['id'] = array('in',$read_persons);
        $read_cate = M('Meter_read_cate')->where($where)->select();
        foreach($read_cate as $k1=>&$v1){

            $record = M('Meter_read_record')->where(array('cate_id'=>$v1['id'],'room_id'=>$find_village_room['pigcms_id'],'village_id'=>$find_village_floor['village_id']))->find();
            if($record){
                $v1['add_time_d'] = date('d',$record['add_time']);
                if(date('d',$record['add_time']) >= $v1['cycle_time']){
                    $v1['status'] = 2;
                    $v1['statusDesc'] = '已抄';
                }else{
                    $v1['status'] = 1;
                    $v1['statusDesc'] = '未抄';
                }
            }else{
                $v1['status'] = 1;
                $v1['statusDesc'] = '未抄';
                $v1['add_time_d'] = '未';
            }

        }
        $arr['read_cate'] = $read_cate;
        $arr['total_page'] = $total_page;
        $this->returnCode(0, $arr);
    }

    public function room_info_new_project()
    {
        $aPage = I('page');
        if(empty($aPage)){
            $this->returnCodeError('分页参数必须穿');
        }
        $layer_id = I('layer_id');
        if(empty($layer_id)){
            $this->returnCodeError('楼层id必须存在');
        }
        $arr = [];
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $vacancy_where['layer_id'] = $layer_id;
        $vacancy_where['uid'] = array('neq',0);
        $vacancy_list = $database_house_village_user_vacancy->house_village_user_vacancy_page_list_room_new($vacancy_where , true , 'pigcms_id asc' , 9999999);
        $vacancy_list = $vacancy_list['result']['list'];

        if($vacancy_list){
            $total_page = count($vacancy_list);
        }else{
            $total_page = 0;
        }
        $vacancy_arr = [];
        foreach($vacancy_list as $k1=>$v1) {
            $list['page'] = $k1 + 1;
            $list['room_id'] = $v1['pigcms_id'];
            $list['room_info'] = $v1['layer'] . '#'.$v1['room'];
            $vacancy_arr[] = $list;
        }

        if($vacancy_arr){
            $arr['start_room_info'] = '';
            $arr['last_room_info'] = '';
            foreach($vacancy_arr as $k=>$v){
                if($v['page'] == $aPage){
                    $pigcms_id = $v['room_id'];
                }

                if($v['page'] == ($aPage-1)){
                    $arr['start_room_info'] = $v['room_info'];
                }
                if($v['page'] == ($aPage+1)){
                    $arr['last_room_info'] = $v['room_info'];
                }
            }
        }
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_vacancy = D('House_village_user_vacancy');

        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        //$pigcms_id = I('pigcms_id');//房间id

        $bind_where['pigcms_id'] = $pigcms_id;
//查询 房间信息 单元信息 小区信息
        $find_village_room = $database_house_village_user_vacancy->get_find_room_info($pigcms_id , "pigcms_id,uid,name,phone,floor_id,village_id,layer,layer_id,room,housesize,single_id");
        $find_village_floor = $database_house_village_floor->get_unit_find($find_village_room['floor_id'] , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_room['village_id'] , 'village_name,village_address');
        $find_info = array(
            'room_id'         =>  $find_village_room['pigcms_id'],//房间id
            'user_name'         =>  $find_village_room['name'],//业主名称
            'user_phone'         =>  $find_village_room['phone'],//业主联系方式
            'vacancy_layer'         =>  $find_village_room['layer'],
            'vacancy_floor_id'      =>  $find_village_room['floor_id'],
            'vacancy_room'          =>  $find_village_room['room'],
            'vacancy_housesize'          =>  $find_village_room['housesize'],
            'village_name'          =>  $find_village['village_name'],
            'village_address'       =>  $find_village['village_address'],
            'floor_name'            =>  $find_village_floor['floor_name'],
            'floor_layer'           =>  $find_village_floor['floor_layer'],
            'village_id'            =>  $find_village_floor['village_id'],
//            'room_address' => $find_village['village_name'].' '.$find_village_floor['floor_layer'].$find_village_floor['floor_name'].$find_village_room['layer'].'#'.$find_village_room['room']
            'room_address' => $find_village['village_name'].' '.D('House_village')->get_single_floor_room($find_village_room['single_id'],$find_village_room['floor_id'],$find_village_room['layer_id'],$find_village_room['pigcms_id'],$find_village_room['village_id'])

        );
        $arr['find_info'] = $find_info;


        $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$find_village_floor['village_id'],'status'=>1))->select();
        if(empty($read_person)){
            $this->returnCode('20090243');
        }
        foreach($read_person as $k=>$v){
            $read_persons[] = $v['cate_id'];
        }
        $where['id'] = array('in',$read_persons);
        $read_cate = M('Meter_read_cate')->where($where)->select();
        $month_start_time = strtotime(date("Y-m-01", time()));
        foreach($read_cate as $k1=>&$v1){

            $record = M('Meter_read_record')->order('add_time DESC')->where(array('cate_id'=>$v1['id'],'room_id'=>$find_village_room['pigcms_id'],'village_id'=>$find_village_floor['village_id']))->find();

            if($record){
                $add_time_d = date('d',$record['add_time']);
                if($record['add_time'] < $month_start_time){
                    $v1['status'] = 1;
                    $v1['statusDesc'] = '未抄';
                }elseif($record['add_time'] >= $month_start_time && intval($add_time_d) >= intval($v1['cycle_time'])){
                    $v1['status'] = 2;
                    $v1['statusDesc'] = '已抄';
                }else{
                    $v1['status'] = 1;
                    $v1['statusDesc'] = '未抄完';
                }
            }else{
                $v1['status'] = 1;
                $v1['statusDesc'] = '未抄';
            }

        }
        $arr['read_cate'] = $read_cate;
        $arr['total_page'] = $total_page;
        $this->returnCode(0, $arr);
    }


    public function room_info()
    {
        $database_house_village_user_bind = D('House_village_user_bind');
        $database_house_village_user_vacancy = D('House_village_user_vacancy');

        $database_house_village = D('House_village');
        $database_house_village_floor = D('House_village_floor');
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }

        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $cate_id = I('cate_id');//水电煤分类id
        if(empty($cate_id)){
            $this->returnCode('20045009');
        }
        $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$village_id,'status'=>1,'cate_id'=>$cate_id))->find();
        if(empty($read_person)){
            $this->returnCode('20090243');
        }
        $now_user = D('User')->get_user($this->_uid);
        $pigcms_id = I('pigcms_id');//房间id
        if(!$pigcms_id){
            $this->returnCode('20090171');
        }

        $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$village_id,'status'=>1,'cate_id'=>$cate_id))->find();
        if(empty($read_person)){
            $this->returnCode('20090243');
        }
        $bind_where['pigcms_id'] = $pigcms_id;

        $arr = [];

        //查询 房间信息 单元信息 小区信息
        $find_village_room = $database_house_village_user_vacancy->get_find_room_info($pigcms_id , "pigcms_id,uid,name,phone,floor_id,village_id,layer,room,housesize,single_id");
        $find_village_floor = $database_house_village_floor->get_unit_find($find_village_room['floor_id'] , 'village_id,floor_name,floor_layer');
        $find_village = $database_house_village->get_village_info($find_village_room['village_id'] , 'village_name,village_address');
        $find_info = array(
            'room_id'         =>  $find_village_room['pigcms_id'],//房间id
            'user_name'         =>  $find_village_room['name'],//业主名称
            'user_phone'         =>  $find_village_room['phone'],//业主联系方式
            'user_uid'         =>  $find_village_room['uid'],//业主uid
            'vacancy_layer'         =>  $find_village_room['layer'],
            'vacancy_floor_id'      =>  $find_village_room['floor_id'],
            'vacancy_room'          =>  $find_village_room['room'],
            'vacancy_housesize'          =>  $find_village_room['housesize'],
            'village_name'          =>  $find_village['village_name'],
            'village_address'       =>  $find_village['village_address'],
            'floor_name'            =>  $find_village_floor['floor_name'],
            'floor_layer'           =>  $find_village_floor['floor_layer'],
            'village_id'            =>  $find_village_floor['village_id'],
            'room_address' => $find_village['village_name'].' '.D('House_village')->get_single_floor_room($find_village_room['single_id'],$find_village_room['floor_id'],$find_village_room['layer_id'],$find_village_room['pigcms_id'],$find_village_room['village_id'])
        );
        $arr['find_info'] = $find_info;

        $read_cate = M('Meter_read_cate')->where(array('id'=>$cate_id,'village_id'=>$village_id))->find();
        if(empty($read_cate)){
            $this->returnCode('20045009');
        }
        $where['cate_id'] = $read_cate['id'];
        $where['village_id'] = $village_id;
        $read_project_list = M('Meter_read_project')->where($where)->select();
        if(empty($read_project_list)){
            $this->returnCode('20090246');
        }
        $room_ids_arr = '';
//        foreach($read_project_list as $k=>$v){
//            if($v['room_id']){
//                // $room_ids = explode(',',$v['room_id']);
//                $room_ids_arr .= $v['room_id'].',';
//            }
//        }
//        $room_ids_arr = trim($room_ids_arr, ',');
//        $room_ids_arr = explode(',',$room_ids_arr);
////        var_dump($room_ids_arr);
////        var_dump($pigcms_id);
//        if(in_array($pigcms_id,$room_ids_arr)){
//            $where['room_id'] = $pigcms_id;
//            $where['floor_id'] = $find_village_room['floor_id'];
//            $where['village_id'] = $village_id;
//            $where['room_id'] = $find_village_room['pigcms_id'];
//            $record = M('Meter_read_record')->where($where)->order('id desc')->find();
//
//
//            if($record){
//                $arr['start_num'] = $record['end_num'];
//            }else{
//                $arr['start_num'] = 0.00;
//            }
//            $arr['room_project'] = array(
//                'unit_price'=>$read_cate['unit_price'],//单价
//                'rate'=>$read_cate['rate'],//倍率
//                'pool'=>$read_cate['pool'],//公摊
//            );
//
//        }else{
//            $arr['room_project'] = [];
//        }
        foreach($read_project_list as $k=>$v){
            if($v['room_id']){
                $room_ids = explode(',',$v['room_id']);
                foreach($room_ids as $k1=>$v1){
                    if($pigcms_id == $v1){
                        $where['room_id'] = $pigcms_id;
                        $where['floor_id'] = $find_village_room['floor_id'];
                        $where['village_id'] = $village_id;
                        $record = M('Meter_read_record')->where($where)->order('id desc')->find();
                        if($record){
                            $arr['start_num'] = $record['end_num'];
                        }else{
                            $arr['start_num'] = 0.00;
                        }
                        $arr['room_project'] = array(
                            'unit_price'=>$v['unit_price'],//单价
                            'rate'=>$v['rate'],//倍率
                            'pool'=>$v['pool'],//公摊
                        );

                    }
                }

            }
        }
        if (empty($arr['room_project'])) {
            $this->returnCode('20090242');
        }
        if(empty($arr['room_project']['unit_price'])){
            $arr['room_project'] = [];
        }
        $this->returnCode(0, $arr);
    }


    //移动抄表==>提交数据
    public function add_meter_read()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }
        $cate_id = I('cate_id');//水电煤分类id
        if(empty($cate_id)){
            $this->returnCode('20045009');
        }

        $room_id = I('room_id');//房间ID
        if(empty($room_id)){
            $this->returnCode('20120050');
        }
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $find_village_room = $database_house_village_user_vacancy->get_find_room_info($room_id , "pigcms_id,uid,name,phone,floor_id,village_id,layer,room,housesize");
        $floor_id = I('floor_id');//房间单元ID
        if(empty($floor_id)){
            $this->returnCode('20120051');
        }

        $user_bind_id = I('user_bind_id');//业主ID
        if(empty($user_bind_id)){
            $this->returnCode('20090009');
        }

        $user_bind_phone = I('user_bind_phone');//业主手机号
        if(empty($user_bind_phone)){
            $this->returnCode('20090244');
        }

        $start_num = I('start_num',0,'floatval');//起度
        $end_num = I('end_num',0,'floatval');//止度
        if(empty($end_num)){
            $this->returnCode('20090245');
        }

        $where['room_id'] = $room_id;
        $where['floor_id'] = $floor_id;
        $where['village_id'] = $village_id;
        $where['cate_id'] = $cate_id;
        $record = M('Meter_read_record')->where($where)->order('id desc')->find();
        // 获取最小 起度
        if($record){
            $start_num_min = $record['end_num'];
        }else{
            $start_num_min = 0.00;
        }
//        dump($start_num);
//        dump($start_num_min);die;
        if (!$start_num) {
            $start_num = $start_num_min;
        }
        if (floatval($start_num)>floatval($end_num)) {
            $this->returnCodeError('止度不能小于起度');
        }
        /*if (floatval($start_num_min)>floatval($start_num)) {
            $this->returnCodeError('当前起度不能小于上次抄表的止度'.$start_num_min);
        }*/
        $read_person = M('Meter_read_person')->where(array('uid'=>$house_worker['wid'],'village_id'=>$village_id,'status'=>1,'cate_id'=>$cate_id))->find();
        if(empty($read_person)){
            $this->returnCode('20090243');
        }

        $project = M('Meter_read_project')->where(array('cate_id'=>$cate_id,'village_id'=>$village_id))->select();
        if(empty($project)){
            $this->returnCode('20090246');
        }
        $room_ids_arr = '';
        foreach($project as $k=>$v){
            if($v['room_id']){
                $room_ids_arr .= $v['room_id'].',';
            }
        }
        $room_ids_arr = trim($room_ids_arr, ',');
        $room_ids_arr = explode(',',$room_ids_arr);
        if(in_array($room_id,$room_ids_arr)){
            $data['village_id'] = $village_id;
            $data['floor_id'] = $floor_id;
            $data['room_id'] = $room_id;
            $data['cate_id'] = $cate_id;
            $data['project_id'] = $v['id'];//项目id
            $data['user_bind_id'] = $user_bind_id;//业主id
            $data['user_name'] = $find_village_room['name'];//业主名称
            $data['user_bind_phone'] = $user_bind_phone;//业主手机号
            $data['unit_price'] = $v['unit_price'];//单价
            $data['rate'] = $v['rate'];//倍率
            $data['pool_ammeter'] = $v['pool'];//公摊
            $data['person_id'] = $house_worker['wid'];//负责人ID
            $data['start_num'] = $start_num;//起度
            $data['end_num'] = $end_num;//止度
            $data['add_time'] = time();
            $data['cost_num'] = (floatval($end_num)-floatval($start_num)+floatval($v['pool'])*floatval($v['rate']));///未缴数量//($data['last_ammeter'] - $data['start_ammeter'] +$data['pool_ammeter'])*$data['rate']
            $data['cost_money'] = $data['cost_num'] * $v['unit_price'];//未缴费用//$data['unit_price'] * $data['cost_num']
            $insertID = M('Meter_read_record')->data($data)->add();
            if($insertID){
                // 金额 = （止度-起度+公摊）*倍率 * 单价
                $meter_read_cate = M('Meter_read_cate')->where(['id'=>$cate_id])->find();
                $where_bind = array(
                    'floor_id'=>$floor_id,
                    'vacancy_id'=>$room_id,
                    'type'=> ['in',[0,3]],
                    'status' => ['not in', [3,4]],
                );
                $res = M('House_village_user_bind')->where($where_bind)->find();
                if($res){
                    $ydate = date('Y', time());
                    $mdate = date('m', time());
                    $gas['ydate']= $electric['ydate']= $water['ydate'] = $ydate? $ydate : '';
                    $gas['mdate']= $electric['mdate']= $water['mdate'] = $mdate? $mdate : '';
                    $gas['type']= $electric['type']= $water['type'] = 1;
                    $gas['village_id']= $electric['village_id']= $water['village_id'] = $this->village_id;
                    $gas['uid']= $electric['uid']= $water['uid'] = $res['uid'];
                    $gas['usernum']= $electric['usernum']= $water['usernum'] = $res['usernum'];
                    $gas['name']= $electric['name']= $water['name'] = $res['name'];
                    $gas['phone']= $electric['phone']= $water['phone'] = $res['phone'];
                    $gas['bind_id']= $electric['bind_id']= $water['bind_id'] = $res['pigcms_id'];
                    $gas['add_time']= $electric['add_time']= $water['add_time'] = time();
                }
                if($meter_read_cate && $meter_read_cate['cate_name'] == '电费' && $data['cost_money']){
                    $where_bind = array(
                        'floor_id'=>$floor_id,
                        'vacancy_id'=>$room_id,
                        'type'=> ['in',[0,3]],
                        'status' => ['not in', [3,4]],
                    );
                    M('House_village_user_bind')->where($where_bind)->setInc('electric_price',$data['cost_money']);
                    $electric['electric_price'] = $data['cost_money'];
                    M('House_village_user_paylist')->data($electric)->add();
                    M('House_village_user_edit_price_record')->add(['pigcms_id'=>$res['pigcms_id'],'money'=>$data['cost_money'],'detail'=>'增加'.$data['cost_money'].'元','action'=>'移动抄表-增加','add_time'=>time(),'name'=>$bind_info['name'],'phone'=>$bind_info['phone'],'type'=>2]);
                }elseif($meter_read_cate && ($meter_read_cate['cate_name'] == '煤气费' || $meter_read_cate['cate_name'] == '燃气费') && $data['cost_money']){
                    $where_bind = array(
                        'floor_id'=>$floor_id,
                        'vacancy_id'=>$room_id,
                        'type'=> ['in',[0,3]],
                        'status' => ['not in', [3,4]],
                    );
                    M('House_village_user_bind')->where($where_bind)->setInc('gas_price',$data['cost_money']);
                    $gas['gas_price'] = $data['cost_money'];
                    M('House_village_user_paylist')->data($gas)->add();
                    M('House_village_user_edit_price_record')->add(['pigcms_id'=>$res['pigcms_id'],'money'=>$data['cost_money'],'detail'=>'增加'.$data['cost_money'].'元','action'=>'移动抄表-增加','add_time'=>time(),'name'=>$bind_info['name'],'phone'=>$bind_info['phone'],'type'=>3]);
                }elseif($meter_read_cate && $meter_read_cate['cate_name'] == '水费' && $data['cost_money']){
                    $where_bind = array(
                        'floor_id'=>$floor_id,
                        'vacancy_id'=>$room_id,
                        'type'=> ['in',[0,3]],
                        'status' => ['not in', [3,4]],
                    );
                    M('House_village_user_bind')->where($where_bind)->setInc('water_price',$data['cost_money']);
                    $water['water_price'] = $data['cost_money'];
                    M('House_village_user_paylist')->data($water)->add();
                    M('House_village_user_edit_price_record')->add(['pigcms_id'=>$res['pigcms_id'],'money'=>$data['cost_money'],'detail'=>'增加'.$data['cost_money'].'元','action'=>'移动抄表-增加','add_time'=>time(),'name'=>$bind_info['name'],'phone'=>$bind_info['phone'],'type'=>1]);
                }
                //新增优化 start
                $address = D('House_village')->get_single_floor_room($res['single_id'],$res['floor_id'],$res['layer_id'],$res['vacancy_id'],$village_id);
                $openid = D('User')->where(['uid'=>$res['uid']])->getField('openid');
                //$house_village_name = D('House_village')->where(['village_id'=>$village_id])->getField('village_name');
                $house_village = D('House_village')->where(['village_id'=>$village_id])->field('village_name,property_id')->find();
                if($openid){
                    $model = new templateNews(C('config.wechat_appid'), C('config.wechat_appsecret'));
                    $keyword = '尊敬的业主，您有新的账单';
                    $remark = '您的待缴总额剩余：￥'.$data['cost_money'].'元，点击缴费！';
                    $href = C('config.site_url').'/packapp/village/pages/village/my/payMentlist?village_id='.$village_id.'&pigcms_id='.$res['pigcms_id'];
                    $model->sendTempMsg('TM01008',
                        array(
                            'href' => $href,
                            'wecha_id' => $openid,
                            'first' => $keyword,
                            'keynote1' => $house_village['village_name'],
                            'keynote2' => $address,
                            'remark' => $remark
                        ),0,$house_village['property_id'],1
                    );
                }
                //新增优化 end
                $this->returnCodeOk(L_('上传成功!'));
            }else{
                $this->returnCodeOk(L_('上传失败!'));
            }

        }else{
            $this->returnCode('20090247');
        }

    }

    public function meter_read_cate()
    {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $read_cate = M('Meter_read_cate')->where(array('village_id'=>$village_id))->select();
        $dataList = [];
        foreach($read_cate as $v){
            $list['cate_id'] = $v['id'];
            $list['cate_name'] = $v['cate_name'];
            $list['village_id'] = $v['village_id'];
            $dataList[] = $list;
        }
        $arr = [];
        $test_cate_list = array(
            'cate_name'=>'全部',
            'cate_id'=>'',
            'village_id' =>''
        );
        array_unshift($dataList,$test_cate_list);
        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);
    }

    //移动抄表(对应房间)==>记录
    public function record_room_list()
    {
        $room_id = I('room_id');
        if(empty($room_id)){
            $this->returnCode('20120038');
        }
        $aPage = I('page',1);
        $where = [];
        $cate_id = I('cate_id');
        if($cate_id){
            $where['cate_id'] = $cate_id;
        }
        $add_time = I('add_time');
        if($add_time){
            $start_time = strtotime($add_time.'00:00:00');
            $end_time = strtotime($add_time.'23:59:59');
            $where['add_time'] = array('between',array($start_time,$end_time));
        }
        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village_floor = D('House_village_floor');
        $record_list = M('Meter_read_record')->where(array('room_id'=>$room_id))->where($where)->page($aPage,10)->select();
        $record_list_count = M('Meter_read_record')->where(array('room_id'=>$room_id))->where($where)->count();

        $arr = [];
        $dataList = [];
        foreach($record_list as $k=>$v){
            $list['add_time'] = date('Y-m-d H:i:s',$v['add_time']);
            $list['start_num'] = $v['start_num'];//起度
            $list['end_num'] = $v['end_num'];//止度
            $users = D('User')->where(array('uid'=>$v['uid'],'status'=>1))->find();
            $user = D('User')->where(array('uid'=>$v['person_id'],'status'=>1))->find();
            $house_worker = D('House_worker')->where(array('wid'=>$v['person_id'],'is_del'=>0,'status'=>1,'village_id'=>$v['village_id']))->find();
            $list['user_name'] = $users['nickname'];
            $list['worker_name'] = $house_worker['name'];
            $find_village_room = $database_house_village_user_vacancy->get_find_room_info($v['room_id'] , "uid,name,phone,floor_id,village_id,layer,room,housesize");
            $find_village_floor = $database_house_village_floor->get_unit_find($find_village_room['floor_id'] , 'village_id,floor_name,floor_layer');
            $list['room_name'] = $find_village_room['room'];
            $list['user_name'] = $find_village_room['name'];
            $list['user_phone'] = $find_village_room['phone'];
            $list['user_address'] = $find_village_floor['floor_layer'].$find_village_floor['floor_name'].$find_village_room['layer'].'#'.$find_village_room['room'];

            $project = M('Meter_read_project')->where(array('id'=>$v['project_id'],'village_id'=>$v['village_id'],'cate_id'=>$v['cate_id']))->find();
            $cate = M('meter_read_cate')->where(array('id'=>$v['cate_id']))->find();
            $list['cate_name'] = $cate['cate_name'];
            $list['project_name'] = $project['project_name'];
            $list['unit_price'] = $project['unit_price'];//单价
            $list['rate'] = $project['rate'];//倍率
            $list['pool'] = $project['pool'];//公摊
            $dataList[] = $list;
        }
        $arr['dataList'] = $dataList;
        $arr['record_list_count'] = $record_list_count;
        $this->returnCode(0, $arr);
    }


    //移动抄表所有记录===>已完成
    public function record_list()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $aPage = I('page',1);
        $where = [];
        $cate_id = I('cate_id');
        if($cate_id){
            $where['cate_id'] = $cate_id;
        }
        $add_time = I('add_time');
        if($add_time){
            $start_time = strtotime($add_time.'00:00:00');
            $end_time = strtotime($add_time.'23:59:59');
            $where['add_time'] = array('between',array($start_time,$end_time));
        }
        $keyword = I('keyword');
        if($keyword){
            $where['user_name|user_bind_phone'] = $keyword;
        }
        //增加工作人员判断
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $village_user_bind['village_id'] = $village_id;
        $village_user_bind['type'] = 4;
        $village_user_bind['uid'] = $this->_uid;
        $village_user_bind['status'] = ['not in', [3,4]];
        $bind_info = M('House_village_user_bind')->where($village_user_bind)->find();
        if(empty($bind_info)){
            $this->returnCode('20120052');
        }
        $house_worker = D('House_worker')->where(array('village_id'=>$bind_info['village_id'],'phone'=>$bind_info['phone'],'status'=>1,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20120052');
        }

        $database_house_village_user_vacancy = D('House_village_user_vacancy');
        $database_house_village_floor = D('House_village_floor');
        $record_list_count = M('Meter_read_record')->where(array('person_id'=>$house_worker['wid']))->where($where)->count();
        $record_list = M('Meter_read_record')->where(array('person_id'=>$house_worker['wid']))->where($where)->order('add_time desc')->page($aPage,10)->select();
        $arr = [];
        $dataList = [];
        foreach($record_list as $k=>$v){
            $list['add_time'] = date('Y-m-d H:i:s',$v['add_time']);
            $list['start_num'] = $v['start_num'];//起度
            $list['end_num'] = $v['end_num'];//止度
            $users = D('User')->where(array('uid'=>$v['uid'],'status'=>1))->find();
            //$user = D('User')->where(array('uid'=>$v['person_id'],'status'=>1))->find();
            $house_worker = D('House_worker')->where(array('wid'=>$v['person_id'],'is_del'=>0,'status'=>1,'village_id'=>$v['village_id']))->find();
            $list['user_name'] = $users['nickname'];
            $list['worker_name'] = $house_worker['name'];
            $find_village_room = $database_house_village_user_vacancy->get_find_room_info($v['room_id'] , "uid,name,phone,floor_id,village_id,layer,room,housesize");
            $find_village_floor = $database_house_village_floor->get_unit_find($find_village_room['floor_id'] , 'village_id,floor_name,floor_layer');
            $list['room_name'] = $find_village_room['room'];
            $list['user_name'] = $find_village_room['name'];
            $list['user_phone'] = $find_village_room['phone'];
            $list['user_address'] = $find_village_floor['floor_layer'].$find_village_floor['floor_name'].$find_village_room['layer'].'#'.$find_village_room['room'];

            $project = M('Meter_read_project')->where(array('id'=>$v['project_id'],'village_id'=>$v['village_id'],'cate_id'=>$v['cate_id']))->find();
            $cate = M('meter_read_cate')->where(array('id'=>$v['cate_id']))->find();
            $list['cate_name'] = $cate['cate_name'];
            $list['project_name'] = $project['project_name'];
            $list['unit_price'] = $project['unit_price'];//单价
            $list['rate'] = $project['rate'];//倍率
            $list['pool'] = $project['pool'];//公摊
            $dataList[] = $list;
        }
        $arr['dataList'] = $dataList;
        $arr['record_list_count'] = $record_list_count;
        $this->returnCode(0, $arr);
    }




    /**区块-wan*/
    // 访客开门
    private function time_list($time_limit = 1) {
        $time_arr = array();
        $time_arr[] = array(
            'value'=>'1小时',
            'type'=>'1',
            'time'=>'1'
        );
        if ($time_limit>=2) {
            $time_arr[] = array(
                'value'=>'2小时',
                'type'=>'1',
                'time'=>2
            );
        }
        if ($time_limit>=3) {
            $time_arr[] = array(
                'value'=>'3小时',
                'type'=>'1',
                'time'=>3
            );
        }
        if ($time_limit>=5) {
            $time_arr[] = array(
                'value'=>'5小时',
                'type'=>'1',
                'time'=>5
            );
        }
        if ($time_limit>=8) {
            $time_arr[] = array(
                'value'=>'8小时',
                'type'=>'1',
                'time'=>8
            );
        }
        if ($time_limit>=10) {
            $time_arr[] = array(
                'value'=>'10小时',
                'type'=>'1',
                'time'=>10
            );
        }
        if ($time_limit>=12) {
            $time_arr[] = array(
                'value'=>'12小时',
                'type'=>'1',
                'time'=>12
            );
        }
        if ($time_limit>12) {
            $days=intval($time_limit*1/24);
            for($i=1;$i<=$days;$i++){
                $key_val = array(
                    'value' => "{$i}天",
                    'type' => "2",
                    'time' => $i
                );
                $time_arr[] = $key_val;
            }
        }

        return $time_arr;
    }

    public function visitor_list_open() {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_info = M('House_village')->where(array('village_id' => $village_id))->field('owe_property_open_door, owe_property_open_door_day, temporary_visitor_switch,temporary_visitor_time')->find();
        $owe_property_days = 0;
        $temporary_visitor_time_limit = 168; // 默认168小时 即 7天
        if ($this->config['house_village_temporary_visitor_time'] > 0) {
            $temporary_visitor_time_limit = floatval($this->config['house_village_temporary_visitor_time']);
        }
        if ($village_info['temporary_visitor_time'] > 0) {
            if ($this->config['house_village_temporary_visitor_time'] > 0 && $village_info['temporary_visitor_time'] < $this->config['house_village_temporary_visitor_time']) {
                $temporary_visitor_time_limit = floatval($village_info['temporary_visitor_time']);
            }
        }
        if(empty($this->_uid)){
            $this->returnCode('20000009');
        }
        $uid = $this->_uid;
        $now_village_bind= D('House_village_user_bind')->get_one_by_bindId($pigcms_id);
        if (empty($now_village_bind)) {
            $this->returnCode('20120004');
        }
        $info = array(
            'tip' => 0,
            'tip_info' => ''
        );
        // 处理下分享提示图片
        $visitor_open_img = $this->config['site_url'] . '/static/images/house/shareMask.png';
        // 处理返回可选择时间
        $time_list = $this->time_list($temporary_visitor_time_limit);
        if ($now_village_bind['type'] == 4) {
            // 考虑到安全问题，工作人员门禁权限不可分享
            $info['tip'] = 1;
            $info['tip_info'] = '工作人员不能分享门禁';
            $village_floor_list = [
                'list' => [],
                'visitor_open_img' => $visitor_open_img,
                'info' => $info,
                'temporary_visitor_time_limit' => $temporary_visitor_time_limit,
                'time_list' => $time_list
            ];
            $this->returnCode(0, $village_floor_list);
        } else {
            $userTimes =  D('House_village_user_bind')->getUserEndTime($pigcms_id);
            $dayTimes = strtotime(date('y-m-d', time()));
            if (isset($userTimes['propertyEndTime'])&&$userTimes['propertyEndTime']&&$userTimes['propertyEndTime']<$dayTimes) {
                $info['tip'] = 1;
                $info['tip_info'] = '您的权限已到期，请联系物业管理人员！';
            }
        }
        // 处理下分享提示图片
        $visitor_open_img = $this->config['site_url'] . '/static/images/house/shareMask.png';
        // 获取所有该用户在小区的开门权限（工作人员除外-考虑到安全性，主要是工作人员拥有对应小区所有门禁开门权限）
        $m_house_village_door_user = M('House_village_door_user');
        $m_house_village_floor = M('House_village_floor');
        $m_house_village_door = M('House_village_door');
        $m_house_village_user_bind = M('House_village_user_bind');
        $d_house_face_device = M('House_face_device');

        $where['a.uid'] = $uid;
        $where['a.status'] = 1;
        $where['b.village_id'] = $village_id;
        $aUserSelect = $m_house_village_user_bind->alias('a')
            ->join('LEFT JOIN pigcms_house_village as b on b.village_id=a.village_id')
            ->distinct(true)
            ->field(array('a.pigcms_id','a.parent_id','a.type','a.name','a.village_id', 'a.floor_id', 'a.property_price', 'a.property_endtime', 'a.phone', 'b.village_name', 'b.village_address', 'b.owe_property_open_door', 'b.owe_property_open_door_day'))
            ->where($where)
            ->order('a.type DESC')
            ->select();

        // 处理数据-层次为  小区-门禁-具体信息
        $open_list_info = array();
        // 查询出来的门禁信息存储
        $door_list_info = array();
        // 查询出来的单元信息存储
        $floor_list_info = array();
        // 查询出来的可以开门的信息存储
        $aDoor_is_open = array();
        // 存储信息
        $bind_info = array();
        // 是否有蓝牙门禁
        $is_ly = false;
        // 是否有人脸门禁
        $is_face = false;

        $aDoor = array();
        $db_house_village_public_area = M('House_village_public_area');
        $house_village_public_area = $db_house_village_public_area->where(['village_id' => $village_id])->getField('public_area_id,public_area_name');
        if (!empty($aUserSelect)) {
            foreach ($aUserSelect as $k => $v) {
                if ($v['type'] == 1 || $v['type'] == 2) {
                    // 家属和租客 物业费信息以业主为准
                    if ($bind_info[$v['parent_id']]) {
                        $v['property_price'] = $bind_info[$v['parent_id']]['property_price'];
                        $v['property_endtime'] = $bind_info[$v['parent_id']]['property_endtime'];
                    } else {
                        $msg = $m_house_village_user_bind->where(array('pigcms_id' => $v['parent_id']))->field('property_price, property_endtime')->find();
                        $v['property_price'] = $msg['property_price'];
                        $v['property_endtime'] = $msg['property_endtime'];
                    }
                }
                $bind_info[$v['pigcms_id']] = $v;
                if (!$open_list_info[$v['village_id']]) {
                    // 处理小区层信息
                    $open_list_info[$v['village_id']] = array(
                        'village_name' => $v['village_name'],
                        'village_address' => $v['village_address']
                    );
                    // 放置门禁信息数组
                    $open_list_info[$v['village_id']]['door_list'] = array();
                }
                // 避免重复查询门禁信息
                if ($door_list_info && $door_list_info[$v['village_id']]) {
                    $aDoorList = $door_list_info[$v['village_id']];
                } else {
                    $condition_door['door_status'] = 1;
                    $condition_door['village_id'] = $v['village_id'];
                    $aDoorList = $m_house_village_door->group('village_id, door_device_id')->field(true)->where($condition_door)->select();
                    if (!empty($aDoorList) && !$is_ly) {
                        $is_ly = true;
                    }
                    // 获取对应的人脸门禁设备
                    $condition_face_door['device_status'] = 1;
                    $condition_face_door['village_id'] = $v['village_id'];
                    $condition_face_door['is_del'] = 0;
                    $aFaceDoorList = $d_house_face_device->group('village_id, device_id')->field(true)->where($condition_face_door)->select();
                    if (!empty($aFaceDoorList) && !$is_face) {
                        $is_face = true;
                    }
                    if ($aFaceDoorList) {
                        $aDoorList = array_merge($aDoorList, $aFaceDoorList);
                    }
                    $door_list_info[$v['village_id']] = $aDoorList;
                }
                // 默认存在单元门禁
                if (empty($aDoorList)) {
                    unset($open_list_info[$v['village_id']]);
                    continue;
                } else {
                    $open_list_info[$v['village_id']]['have_village_door'] = true;
                    $open_list_info[$v['village_id']]['tip_info'] = '';
                }

                if ($v['type'] == 4) {
                    // 工作人员信息 无法分享
                    continue;
                } else {
                    // 绑定的单元-即拥有该小区的大门和改单元门禁权限
                    $village_floor_id = $v['floor_id'];
                    // 开门到期时间
                    $property_endtime = 0;

                    // 允许开门情况下继续判断
                    if (!$v['property_endtime']) {
                        $ban_open_status = false;   // 是否禁止开门  false 可以开门  true 禁止开门
                    } else {
                        $ban_open_status = false; // 默认可以开门
                        $owe_property_days = 0;
                        if ( $v['property_endtime'] > 0) {
                            // 计算 当前时间到物业截止时间的天数
                            $owe_property_days = (strtotime(date('y-m-d', time())) - strtotime(date('y-m-d', $v['property_endtime']))) / 86400;
                        }
                        if (!$v['owe_property_open_door'] && $v['property_endtime']>0 && (time() > $v['property_endtime'])) {
                            // 判断  不能欠款延期开门 且 当前时间大于 物业截止时间  开门禁止
                            $ban_open_status = true;
                        } else if ($v['owe_property_open_door_day'] > 0 && $owe_property_days >= 0 && $owe_property_days > $v['owe_property_open_door_day']) {
                            // 判断  可以欠款延期开门 且 延期天数大于0 且  当前时间到物业截止时间的天数存在 且大于 延期天数 开门禁止
                            $ban_open_status = true;
                        }
                        // 处理下开门到期时间
                        if ($v['property_endtime'] > 0) {
                            $property_endtime = $v['property_endtime'];
                            if ($v['owe_property_open_door'] && $v['owe_property_open_door_day'] > 0) {
                                $property_endtime +=  $v['owe_property_open_door_day'] * 86400;
                            }
                        }
                    }
                    foreach ($aDoorList as $kk => &$vv) {
                        if (isset($vv['device_id']) && $vv['device_id']>0) {
                            $key = 'face_' . $vv['device_id'];
                            $vv['key_type'] = 'face';
                        } elseif (isset($vv['door_id']) && $vv['door_id']>0) {
                            $key = 'ly_' . $vv['door_id'];
                            $vv['key_type'] = 'ly';
                        } else {
                            fdump('--------------------'.__LINE__,'open_List', true);
                            fdump($vv,'open_List', true);
                            continue;
                        }
                        $floor_arr = [];
                        if (!empty($aDoor_is_open) && !empty($aDoor_is_open[$vv['door_id']])) {

                            // 判断下哪一个有效期更长
                            if ($aDoor_is_open[$key]['door_end_time'] == 0 || ($property_endtime > 0 && $aDoor_is_open[$key]['door_end_time'] && $aDoor_is_open[$key]['door_end_time'] > $property_endtime)) {
                                // 如果已经存在的门禁权限更久 将跳过下面的步骤
                                continue;
                            }
                            // 门禁信息已经查询过，直接赋予新的状态
                            $vv = $aDoor_is_open[$key];
                        } elseif ($vv['floor_id'] != "-1") {
                            $floor_arr = explode(',',$vv['floor_id']);
                            // 避免重复查询单元信息
                            $vv['floor_name'] = $vv['device_name']?$vv['device_name']:$vv['door_name'];
                            $vv['floor_layer'] = '';
                            $vv['door_type'] = 1; // 小区单元门
                        } elseif (isset($vv['public_area_id']) && $vv['public_area_id']>0) {
                            $house_name = C('config.house_name') ? C('config.house_name').L_('大门') : L_('小区').L_('大门');
                            $vv['floor_name'] = $house_village_public_area[$vv['public_area_id']] ? $house_village_public_area[$vv['public_area_id']] : $house_name;
                            $vv['floor_layer'] = $vv['device_name']?$vv['device_name']:$vv['door_name'];
                            $vv['door_type'] = 2; // 小区大门
                        } else {
                            $vv['floor_name'] = $vv['device_name']?$vv['device_name']:$vv['door_name'];
                            $vv['floor_layer'] = '';
                            $vv['door_type'] = 2; // 小区大门
                        }
                        if ($v['type'] == 1 || $v['type'] == 2) {
                            $vv['door_user_type'] = 4; // 家属
                        } else {
                            $vv['door_user_type'] = 1; // 业主
                        }

                        $vv['door_end_time'] = $property_endtime>0?date('Y-m-d H:i', $property_endtime):0;
                        if (isset($vv['door_id']) && $vv['door_id']>0) {
                            $userWhere = array(
                                'user_id' => $uid,
                                'door_fid' => $vv['door_id'],
                            );
                            $aDoorFind = $m_house_village_door_user->field(true)->where($userWhere)->find();
                        } else {
                            $aDoorFind = array();
                        }
                        if (!$ban_open_status && empty($aDoorFind) && $vv['floor_id'] == -1) {
                            if (empty($aDoor_is_open) || empty($aDoor_is_open[$key])) {
                                $vv['open_status'] = 1;
                                $vv['open_status_txt'] = '可以打开';
                                $aDoor[] = $vv;
                                $aDoor_is_open[$key] = $vv;
                            }
                            $aDoor_is_open[$key]['door_user_type'] = 1;
                            $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                        } elseif (!$ban_open_status && empty($aDoorFind) && ($village_floor_id==0 || $vv['floor_id'] == $village_floor_id || in_array($village_floor_id, $floor_arr))) {
                            if (empty($aDoor_is_open) || empty($aDoor_is_open[$key])) {
                                $vv['open_status'] = 1;
                                $vv['open_status_txt'] = '可以打开';
                                $aDoor[] = $vv;
                                $aDoor_is_open[$key] = $vv;
                            }
                            $aDoor_is_open[$key]['door_user_type'] = 1;
                            $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                        } elseif (!$ban_open_status && $aDoorFind['status'] == 1 && ($village_floor_id==0 || $vv['floor_id'] == $village_floor_id || in_array($village_floor_id, $floor_arr))) {
                            if ($aDoorFind == 0 || time() > $aDoorFind['end_time']) {
                                if (empty($aDoor_is_open) || empty($aDoor_is_open[$key])) {
                                    $vv['open_status'] = 1;
                                    $vv['open_status_txt'] = '可以打开';
                                    $aDoor[] = $vv;
                                    $aDoor_is_open[$key] = $vv;
                                }
                                $aDoor_is_open[$key]['door_user_type'] = 1;
                                $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                            } else {
                                $vv['open_status']	=	2;	//时间过期
                                $vv['open_status_txt']	=	'已过期，请联系物业';
                            }
                            $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                        } elseif (!$ban_open_status && $aDoorFind['status'] == 0 && ($village_floor_id==0 || $vv['floor_id'] == $village_floor_id || in_array($village_floor_id, $floor_arr))) {
                            $vv['open_status']	=	0;		//禁止使用
                            $vv['open_status_txt']	=	'您没有权限开门，请联系物业';		//禁止使用
                            $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                        } elseif ($ban_open_status && ($village_floor_id==0 || $vv['floor_id'] == $village_floor_id)) {
                            $vv['open_status']	=	3;//欠物业费
                            $vv['open_status_txt']	=	'您的权限已到期，请联系物业管理人员';
                            $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                        } elseif ($ban_open_status && $vv['floor_id'] == -1) {
                            $vv['open_status']	=	3;//欠物业费
                            $vv['open_status_txt']	=	'您的权限已到期，请联系物业管理人员';
                            $open_list_info[$vv['village_id']]['door_list'][$key] = $vv;
                        }
                    }
                    if (empty($open_list_info[$v['village_id']]['door_list']) && $open_list_info[$v['village_id']]['have_village_door']) {
                        $open_list_info[$v['village_id']]['have_floor_door'] = false;
                        $open_list_info[$v['village_id']]['tip_info'] = '您入住的单元暂未添加门禁';
                    } else {
                        $open_list_info[$v['village_id']]['have_floor_door'] = true;
                    }
                }
            }
        }

        // 处理返回可选择时间
        $time_list = $this->time_list($temporary_visitor_time_limit);

        $village_floor_list = [
            'list' => $aDoor,
            'visitor_open_img' => $visitor_open_img,
            'info' => $info,
            'temporary_visitor_time_limit' => $temporary_visitor_time_limit,
            'time_list' => $time_list
        ];

        $this->returnCode(0, $village_floor_list);
    }



    // 社区添加门禁分享信息
    public function house_village_door_share_add()
    {
        if(empty($this->_uid)){
            $this->returnCode('10044010');
        }
        $uid = $this->_uid;
        if(empty($uid)){
            $this->returnCode('10044010');
        }

        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        // 获取小区信息
        $village_info = M('House_village')->where(array('village_id' => $village_id))->field('temporary_visitor_time, village_name')->find();
        $village_name = $village_info['village_name'];
        $now_village_bind = D('House_village_user_bind')->get_one_by_bindId($pigcms_id);
        $address = $now_village_bind['address'];
        if ($address) {
            if(strpos($address,$village_name) !== false){
                $address_info = $address;
            } else {
                $address_info = $village_name . $address;
            }
        } else {
            $address_info = $village_name;
        }

        // 获取单元信息

        // 选中单元信息处理
        $data = array();
        $data['share_info'] = serialize($_POST['share_info']);
        $data['share_address'] = $address_info;
        $data['village_id'] = $village_id;
        $data['share_uid'] = $uid;
        $data['open_uid'] = 0;
        $now_time = time();
        $data['share_time'] = $now_time;
        // 有时间类型的取时间类型，没有默认为0 即分钟 分享时间计时方式（0: 分钟，1:小时，2:天）
        $share_time_type = !empty($_POST['share_time_type']) ? intval($_POST['share_time_type']) : 0;
        $data['share_time_type'] = $share_time_type;
        $share_time_length = !empty($_POST['share_time_length']) ? $_POST['share_time_length'] : 0;
        if ($share_time_length <= 0) {
            $this->returnCodeError('分享时间不能为零');
        }
        $data['share_time_length'] = $share_time_length;
        // 计算截止时间 是否上传正确

        $temporary_visitor_time_limit = 168; // 默认168小时  即7天
        if ($this->config['house_village_temporary_visitor_time'] > 0) {
            $temporary_visitor_time_limit = floatval($this->config['house_village_temporary_visitor_time']);
        }
        if ($village_info['temporary_visitor_time'] > 0) {
            if ($this->config['house_village_temporary_visitor_time'] > 0 && $village_info['temporary_visitor_time'] < $this->config['house_village_temporary_visitor_time']) {
                $temporary_visitor_time_limit = floatval($village_info['temporary_visitor_time']);
            }
        }
        // 判断时间是否传值正确
//        if (empty($_POST['share_end_time'])) {
//            $this->error_tips('请上传分享有效时间');
//        } elseif ($temporary_visitor_time_limit == -1) {
//            $data['share_end_time'] = strtotime($_POST['share_end_time']);
//        } else {
//            $share_end_time = strtotime($_POST['share_end_time']);
//            $diff_time = intval($share_end_time) - intval($now_time);
//            if ($diff_time > ($temporary_visitor_time_limit*3600)) {
//                $share_end_time = date('Y-m-d H:i', intval($now_time)+(intval($temporary_visitor_time_limit)*3600));
//                $this->error_tips('分享时间不得超过'.$share_end_time);
//            } else {
//                $data['share_end_time'] = strtotime($_POST['share_end_time']);
//                $data['share_time_length'] = intval($diff_time)/3600;
//                $data['share_time_type'] = 1;
//            }
//        }
        if (!empty($share_time_type)) {
            if (0 == $share_time_type) {
                if ($temporary_visitor_time_limit > 0 && $share_time_length > $temporary_visitor_time_limit) {
                    $this->returnCodeError('分享时间不得超过'.($temporary_visitor_time_limit * 60).'分钟');
                }
                $data['share_end_time'] = strtotime("+" . $share_time_length . " minute");
            } elseif (1 == $share_time_type) {
                if ($temporary_visitor_time_limit > 0 && $share_time_length > $temporary_visitor_time_limit) {
                    $this->returnCodeError('分享时间不得超过'.$temporary_visitor_time_limit.'小时');
                }
                $data['share_end_time'] = strtotime("+" . $share_time_length . " hour");
            } elseif (2 == $share_time_type) {
                if ($temporary_visitor_time_limit > 0 && $share_time_length > $temporary_visitor_time_limit) {
                    $this->returnCodeError('分享时间不得超过'.($temporary_visitor_time_limit/24).'天');
                }
                $data['share_end_time'] = strtotime("+" . $share_time_length . " day");
            } else {
                if ($temporary_visitor_time_limit > 0 && $share_time_length > $temporary_visitor_time_limit) {
                    $this->returnCodeError('分享时间不得超过'.($temporary_visitor_time_limit * 60).'分钟');
                }
                $data['share_end_time'] = strtotime("+" . $share_time_length . " minute");
            }
        } else {
            if ($temporary_visitor_time_limit > 0 && $share_time_length > $temporary_visitor_time_limit) {
                $this->returnCodeError('分享时间不得超过'.($temporary_visitor_time_limit * 60).'分钟');
            }
            $data['share_end_time'] = strtotime("+" . $share_time_length . " minute");
        }
        $data['share_use'] = 0;
        $data['share_status'] = 0;
        $addInfo = M('House_village_door_share')->add($data);
        if (!$addInfo) {
            $this->returnCodeError('分享失败');
        } else {
            $base_url = D('House_village')->base_url;
            $my_times = '' . $data['share_time_length'];
            if (0==$data['share_time_type']) {
                $my_times .= '分钟';
            } elseif (1==$data['share_time_type']) {
                $my_times .= '小时';
            } elseif (2==$data['share_time_type']) {
                $my_times .= '天';
            }
            // 处理返回分享信息
            if ($this->config['wechat_share_img']) {
                $imgUrl = replace_file_domain($this->config['wechat_share_img']);
            } else {
                $imgUrl = replace_file_domain($this->config['site_logo']);
            }
            // 微信路径后期换成二维码页面
            $share_weixin_info = array(
                'imgUrl' => $imgUrl,
                'sendFriendLink' => C('config.site_url') . $base_url . "pages/village/my/QRcode?door_share_id=" . $addInfo,
                'tTitle' => '智能访客开门',
                'tContent' => '我赠送一个'.$my_times.'的临时开门权限。来自【'.$data['share_address'].$this->config['house_name'].'】',
                'img' => $this->config['site_url'] . '/static/wxapp/visitor_open.png',
            );
            // 小程序
            if ('village'==$this->config['system_type']) {
                $sendFriendLink = '/pages/village_menu/index?redirect=share_freiend_opendoor&door_share_id='.$addInfo.'&village_id='.$village_id;
            } else {
                $sendFriendLink = '/pages/plat_menu/index?redirect=share_freiend_opendoor&door_share_id='.$addInfo.'&village_id='.$village_id;
            }
            $share_wxapp_info = array(
                'imgUrl' => $imgUrl,
                'sendFriendLink' => $sendFriendLink,
                'tTitle' => '智能访客开门',
                'tContent' => '我赠送一个'.$my_times.'的临时开门权限。来自【'.$data['share_address'].$this->config['house_name'].'】',
                'img' => $this->config['site_url'] . '/static/wxapp/visitor_open.png',
            );
            $return = array();
            $return['door_share_id'] = $addInfo;
            $return['share_address'] = $address_info;
            $return['share_weixin_info'] = $share_weixin_info;
            $return['share_wxapp_info'] = $share_wxapp_info;

            $return['share_wx'] = $this->config['pay_wxapp_important'] && $this->config['pay_wxapp_username'] ? 'wxapp' : 'h5';
            $return['userName'] = $this->config['pay_wxapp_username'];

            $this->returnCode(0, $return);
        }
    }

    public function house_village_door_share_info() {
        $door_share_id	= I('door_share_id');
        if(empty($door_share_id)){
            $this->returnCode('60000003');
        }
        $where = array();
        $where['share_status'] = 0;
        $where['door_share_id'] = $door_share_id;
        $list = M('House_village_door_share')->where($where)->find();
        if (!empty($list) && $list['share_info']) {
            $share_info = $list['share_info'] = unserialize($list['share_info']);
            if (!empty($share_info)) {
                foreach ($share_info as $key =>$val) {
                    $condition_door['door_status'] = 1;
                    $condition_door['door_id'] = $val;
                    $aDoorList	=	M('House_village_door')->group('door_id')->field(true)->where($condition_door)->select();
                    $floor_id = reset($aDoorList)['floor_id'];
                    $data = $list['share_info'][$key] =	M('House_village_floor')->field(array('floor_name','floor_layer', 'floor_id'))->where(array('floor_id'=>$floor_id))->find();
                    if (!empty($aDoorList)) {
                        $aDoorList = reset($aDoorList);
                        $list['share_info'][$key]['floor_id'] = $aDoorList['floor_id'];
                        $list['share_info'][$key]['door_psword'] = $aDoorList['door_psword'];
                        $list['share_info'][$key]['door_id'] = $aDoorList['door_id'];
                        $list['share_info'][$key]['door_device_id'] = $aDoorList['door_device_id'];
                        $list['share_info'][$key]['door_name'] = $aDoorList['door_name'];
                    }
                    if(empty($data) && $aDoorList['floor_id'] == '-1') {
                        $list['share_info'][$key]['floor_name'] = $this->config['house_name'] ? $this->config['house_name'] : L_('小区');
                        $list['share_info'][$key]['floor_layer'] = L_('大门');
                    }
                }
                $list['share_info'] = $this->wxapp_door($list['share_info']);
            }
            // 获取小区信息
            $list['village_name'] = M('House_village')->where(array('village_id' => $list['village_id']))->getField('village_name');
            // 返回二维码链接
            $see_qrcode_img = $this->config['site_url'] . '/index.php?g=Index&c=Recognition_wxapp&a=see_qrcode&type=doorshare&img=1&id='.$door_share_id;
            $list['see_qrcode_img'] = $see_qrcode_img;

            $my_times = '' . $list['share_time_length'];
            if (0==$list['share_time_type']) {
                $my_times .= '分钟';
            } elseif (1==$list['share_time_type']) {
                $my_times .= '小时';
            } elseif (2==$list['share_time_type']) {
                $my_times .= '天';
            }
            $list['share_title'] = '我赠送一个'.$my_times.'的临时开门权限。来自【'.$list['share_address'].$this->config['house_name'].'】';

            $this->returnCode(0,$list);
        } else {
            $this->returnCode(0,array());
        }
    }

    // 获取门禁密码
    private function wxapp_door($aDoor){
        foreach ($aDoor as &$item) {
            if($this->DEVICE_ID=='wxapp'){
                if(strlen($item['door_device_id']) == 17 && substr($item['door_device_id'],-5) == 'BLOCK'){
                    $pwdArr = str_split($item['door_psword']);
                    $new16Pwd = '';
                    foreach($pwdArr as $pwdValue){
                        $new16Pwd .= '0'.$pwdValue;
                    }
                    $lockDate = 'EEA2'.substr($item['door_device_id'],0,12).$new16Pwd.date('ymd').'ED';
                    $item['lockData'] = $lockDate;
                }else{
                    $lockDate = S($item['door_psword'].$item['door_device_id']);
                    if(empty($lockDate)) {
                        $return_msg = file_get_contents("http://o2o-service-qcloud.pigcms.com:8080/dhpkgcomm/app/wxlockData?DEVICEPSW={$item['door_psword']}&DEVICE_ID={$item['door_device_id']}");
                        $return_msg = json_decode($return_msg,true);
                        $item['lockData'] = $return_msg['lockData'];
                        S($item['door_psword'].$item['door_device_id'],$item['lockData'],86400);
                    }else{
                        $item['lockData'] = $lockDate;
                    }
                }
            }
        }
        return $aDoor;
    }

    // 处理分享信息
    public function door_share_info() {
        $share_info = array();
        $share_info['is_owner'] = false;
        if($this->_uid){
            $uid = $this->_uid;
            // 绑定分享id
            $door_share_id = I('door_share_id', 0, 'intval');
            $share_uid = M('House_village_door_share')->where(array('door_share_id'=>$door_share_id))->getField('share_uid');
            if ($share_uid == $uid) {
                $share_info['is_owner'] = true;
            } elseif ($door_share_id > 0) {
                $this->bind_share_user($uid, $door_share_id);
            }
            // 获取绑定的信息
            $bind_share_msg = D('House_village_bind_share')->bind_share_msg($uid);

            if ($bind_share_msg){
                $share_info['share_count'] = count($bind_share_msg);
                $share_info['bind_share_msg'] = $bind_share_msg;
                $now_time = time();
                $is_over = true; // 如果均过期返回true， 如果存在未过期，则返回false
                foreach ($bind_share_msg as &$val) {
                    if ($now_time < $val['share_end_time']) {
                        $is_over = false;
                    }
                }
                $share_info['is_over'] = $is_over;
            }
        } else {
            $this->returnCode('20090009');
        }
        $this->returnCode(0, $share_info);
    }

    // 绑定 分享门禁与用户
    private function bind_share_user($uid, $door_share_id) {
        $door_share = M('House_village_bind_share')->where(array('door_share_id'=>$door_share_id))->find();
        if ($door_share && $door_share['uid'] != $uid) {
            $this->returnCodeError('该链接已被其他人使用，请联系业主重新生成。');
        } elseif (!$door_share) {
            M('House_village_bind_share')->data(array('uid' => $uid, 'door_share_id'=>$door_share_id, 'add_time' => time()))->add();
        }
    }


    // 人脸门禁
    // 获取绑定信息
    public function face_img_info() {
//	    if (!$this->is_weixin_browser && !$this->is_app_browser) {
//            $this->returnCodeError('请在微信或APP中使用本功能！');
//        }
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $add_pigcms_id = $_POST['add_pigcms_id'];
        $now_village_bind= D('House_village_user_bind')->get_one_by_bindId($pigcms_id);
        $d_house_village_user_bind = M('House_village_user_bind');
        $d_house_face_img = M('House_face_img');

        $userTimes =  D('House_village_user_bind')->getUserEndTime($now_village_bind['pigcms_id']);
        $dayTimes = strtotime(date('y-m-d', time()));
        if (isset($userTimes['propertyEndTime'])&&$userTimes['propertyEndTime']&&$userTimes['propertyEndTime']<$dayTimes) {
            $this->returnCodeError('您的权限已到期，请联系物业管理人员！');
        }

//        $now_village_bind = $d_house_village_user_bind->where(array('pigcms_id' => $now_village_bind['pigcms_id']))->find();

        if (4==$now_village_bind['type']) {
            // 获取工作人员信息
            $m_house_worker = M('House_worker');
            if (empty($now_village_bind['uid'])) {
                $this->returnCodeError('请先绑定为平台用户！');
            }
            $now_user = D('User')->get_user($now_village_bind['uid']);
            $worker_info = $m_house_worker->where(array('phone'=>$now_user['phone'],'status'=>1, 'village_id' => $now_village_bind['village_id']))->field('village_id,wid,phone,status,open_door')->find();
            if ($worker_info['open_door'] != 1) {
                $this->returnCodeError('您是物业工作人员，没有权限绑定人脸识别开门！');
            }
        }


        $m_house_face_device = M('House_face_device');
//        $condition_face_device['village_id'] = $village_id;
//        $aDoor_count = $m_house_face_device->field(true)->where($condition_face_device)->count();
//
//        $m_house_camera_device = M('House_camera_device');
//        $condition_camera['village_id'] = $village_id;
//        $camera_count = $m_house_camera_device->field(true)->where($condition_camera)->count();
//
//        if ((!$aDoor_count || $aDoor_count<=0) && (!$camera_count || $camera_count<=0)) {
//            $this->returnCodeError('当前小区没有人脸门禁或者摄像机设备！');
//        }
        if ($add_pigcms_id>0) {
            $where = array(
                'pigcms_id' => $add_pigcms_id,
            );
            $village_info = $d_house_village_user_bind->where($where)->find();
            if (!empty($village_info)) {
                if ($village_id != $village_info['village_id']) {
                    $this->returnCodeError('所选操作对象错误！');
                }
                if ($village_info['pigcms_id'] != $now_village_bind['pigcms_id'] && $village_info['parent_id'] != $now_village_bind['pigcms_id']) {
                    $this->returnCodeError('所选操作对象错误！');
                }
//                if (in_array($village_info['type'], array(4))) {
//                    $this->returnCodeError('所选操作对象错误！');
//                }
                $now_village_bind = $village_info;
            }
        } elseif (0==$now_village_bind['type'] || 3==$now_village_bind['type']) {
            // 新页面出来强制跳转过去
            $base_url = D('House_village')->base_url;
            $rdirect_info = array(
                'url' => $this->config['site_url'] . $base_url . "pages/village/my/selectBindFace",
                'is_rdirect' => true
            );
            $this->returnCode(0, $rdirect_info);
        }
        $now_village_bind['is_rdirect'] = false;
        // 查询正常和加密的人脸图片
        if ($now_village_bind['uid']) {
            $now_village_bind['face_num'] = $d_house_face_img->where(array('uid' => $now_village_bind['uid'], 'status'=>['in', [0,3]], 'img_url' => array('neq', '')))->order('id asc')->limit(3)->count();
        } else {
            $now_village_bind['face_num'] = 0;
        }
        if ($now_village_bind['face_num'] > 0) {
            $now_village_bind['is_bind_face'] = true;
        } else {
            $now_village_bind['is_bind_face'] = false;
        }
        if (!empty($add_pigcms_id)) {
            $where = array(
                'pigcms_id' => $add_pigcms_id,
            );
            $village_info = $d_house_village_user_bind->where($where)->find();
            $uid = $village_info['uid'];
            $add_face_time = $village_info['add_face_time'];
        } else {
            $uid = $now_village_bind['uid'];
            $add_face_time = $now_village_bind['add_face_time'];
        }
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

        //查询图片上传配置
        $face_img_set=D('House_village_info')->where(array('village_id'=>$village_id))->field('face_door_set')->find();
        if (!empty($face_img_set)){
            $now_village_bind['face_img_set']=$face_img_set['face_door_set'];
        }
        $now_village_bind['face_img'] =$face_img_list;
        if ($now_village_bind['add_face_time'] && 0==$now_village_bind['face_img_status'] && time() > ($add_face_time + 60*10)) {
            $now_village_bind['is_new_face'] = true;
        } else {
            $now_village_bind['is_new_face'] = false;
        }
        $this->returnCode(0, $now_village_bind);
    }
    /*     * *图片上传** */
    public function ajax_face_img(){
        fdump_api(['图片上传'.__LINE__,$_FILES,$_POST],'ajax_face_img');
        $errors = [
            UPLOAD_ERR_INI_SIZE => '上传的文件超过了 php.ini 中 upload_max_filesize 选项限制的值',
            UPLOAD_ERR_FORM_SIZE => '上传文件的大小超过了 HTML 表单中 MAX_FILE_SIZE 选项指定的值',
            UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败'
        ];
        if ($_FILES['imgFile']['error'] === UPLOAD_ERR_OK) {
            set_time_limit(0);
            $image = D('Image')->handle(0, 'house', 2, array('size' => 10), false);
            fdump_api(['图片上传'.__LINE__,$image],'ajax_face_img',1);
            if ($image['error']) {
                $this->returnCode(1001, [], $image['message']);
            } else {
                $imageUrl = replace_file_domain($image['url']['imgFile']);
                $whereDevice = ['device_type' => ['not in', [5,6]],'is_del' => 0];
                $faceDeviceCount = M('House_face_device')->where($whereDevice)->count();
                if ($faceDeviceCount<=0) {
                    $info = D('Face_door_a5_service')->faceAnalysisScore($imageUrl);
                    if (!$info['checkImg'] && $info['checkImgErr']) {
                        // 报错
                        $this->returnCode(1001, [], $info['checkImgErr']);
                    }
                }

                $imageUrl_path = $image['url']['imgFile'];
                $this->returnCode(0, ['url' => thumb_img($imageUrl, 200, 200, 'fill'),'imageUrl_path'=>$imageUrl_path, 'imageUrl'=>$imageUrl ]);
            }
        } else {
            $this->returnCode(1001, [], isset($errors[$_FILES['imgFile']['error']]) ? $errors[$_FILES['imgFile']['error']] : '上传失败');
        }
    }
    // 绑定人脸信息
    public function face_img_add() {
//	    if (!$this->is_weixin_browser && !$this->is_app_browser) {
//            $this->returnCodeError('请在微信或APP中使用本功能！');
//        }
        $pigcms_id = I('pigcms_id', '');//绑定用户id
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village_bind= D('House_village_user_bind')->get_one_by_bindId($pigcms_id);
        $d_house_village_user_bind = M('House_village_user_bind');

        $userTimes =  D('House_village_user_bind')->getUserEndTime($now_village_bind['pigcms_id']);
        $dayTimes = strtotime(date('y-m-d', time()));
        if (isset($userTimes['propertyEndTime'])&&$userTimes['propertyEndTime']&&$userTimes['propertyEndTime']<$dayTimes) {
            $this->returnCodeError('您的权限已到期，请联系物业管理人员！');
        }

        $now_village_bind = $d_house_village_user_bind->where(array('pigcms_id' => $now_village_bind['pigcms_id']))->find();

        if (4==$now_village_bind['type']) {
            // 获取工作人员信息
            $m_house_worker = M('House_worker');
            if (empty($now_village_bind['uid'])) {
                $this->returnCodeError('请先绑定为平台用户！');
            }
            $now_user = D('User')->get_user($now_village_bind['uid']);
            $worker_info = $m_house_worker->where(array('phone'=>$now_user['phone'],'status'=>1, 'village_id' => $now_village_bind['village_id']))->field('village_id,wid,phone,status,open_door')->find();
            if ($worker_info['open_door'] != 1) {
                $this->returnCodeError('您是物业工作人员，没有权限绑定人脸识别开门！');
            }
        }

        $m_house_face_device = M('House_face_device');
        $condition_face_device['village_id'] = $village_id;
        $aDoor_count = $m_house_face_device->field(true)->where($condition_face_device)->count();

        $m_house_camera_device = M('House_camera_device');
        $condition_camera =[];
        $condition_camera['village_id'] = $village_id;
        $condition_camera['camera_status'] = 0;
        $camera_count = $m_house_camera_device->field(true)->where($condition_camera)->count();

//        if ((!$aDoor_count || $aDoor_count<=0) && (!$camera_count || $camera_count<=0)) {
//            $this->returnCodeError('当前小区没有人脸门禁或者摄像机设备！');
//        }

        if($_POST){
            $add_pigcms_id = $_POST['add_pigcms_id'];
            if ((!$add_pigcms_id || $add_pigcms_id<=0) && 0==$now_village_bind['type'] && 3==$now_village_bind['type']) {
                $this->returnCodeError('缺少绑定对象！');
            } elseif (!$add_pigcms_id || $add_pigcms_id<=0) {
                $pigcms_id = $now_village_bind['pigcms_id'];
            }
            $face_img = $_POST['face_img'];
            if ($face_img && is_string($face_img)) {
                $face_img = explode(';',$face_img);
            }
            if (empty($face_img)) {
                $this->returnCodeError('请上传人脸识别图片！');
            }
            if (count($face_img)<1) {
                $this->returnCodeError('请最少上传1张图片！');
            }

            $where = array(
                'pigcms_id' => $add_pigcms_id,
            );
            $village_info = $d_house_village_user_bind->where($where)->find();
            if (empty($village_info['uid'])) {
                // 如果绑定这没有注册用户自动帮其注册
                if(empty($village_info['phone']) && $village_info['name']){
                    $village_info['uid'] = D('User')->data(['nickname'=>$village_info['name']])->add();
                }elseif ($village_info['phone']){
                    $village_info['phone'] = trim($village_info['phone']);

                    $where['phone'] = $village_info['phone'];
                    $where['status'] = array('in','0,1');
                    $res = D('User')->where($where)->field('uid')->find();
                    if(empty($res['uid'])){
                        $data_user = array(
                            'nickname' 	=> $village_info['name'],
                            'phone' 	=> $village_info['phone'],
                            'source' 	=> 'houseautoreg',
                        );
                        $reg_result = D('User')->autoreg($data_user);
                        if($reg_result['error_code']){
                            $this->returnCodeError($reg_result['error_code']);
                        }
                        $village_info['uid'] = $reg_result['uid'];
                    }else{
                        $village_info['uid'] = $res['uid'];
                    }
                }
                if ($village_info['uid']) {
                    D('house_village_user_bind')->where(['pigcms_id'=>$add_pigcms_id])->save(['uid'=>$village_info['uid']]);
                } else {
                    $this->returnCodeError('请先绑定为平台用户！');
                }
            }
            $d_house_face_img = M('House_face_img');
            $data = array();
            $img = array();
            $img['uid'] = $village_info['uid'];
            $img['add_time'] = time();
            $img['status'] = 3;
            import('@.ORG.face.word_encryption');
            $word_encryption = new word_encryption();
            foreach ($face_img as $val) {
                if ($val) {
                    $val = str_replace('?x-oss-process=image/resize,m_fill,w_200,h_200', '', $val);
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
            $d_house_face_img->where(array('uid' => $village_info['uid'],'status' => ['in', [0,3]]))->data($save)->save();
            $tip = $d_house_face_img->addAll($data);
            if($tip){
                if ($village_info['uid']) {
                    // 计划任务
                    if ($aDoor_count>0) {
                        $otherParam = [
                            'log_name' => 'userToDevicePlan',
                            'logType' => 'user',
                            'operator_type' => 'userBind',
                            'operator_id' => $pigcms_id,
                            'log_operator' => $now_village_bind['name']?$now_village_bind['name']:'住户_'.$pigcms_id,
                            'log_phone' => $now_village_bind['phone']?$now_village_bind['phone']:'',
                        ];
//                    D('House_village_face_door')->create_village_plan($village_info['village_id'],'house_user_face_device_info', $village_info['uid']);
                        D('House_face_img')->house_user_face_device_info($village_info['uid'],$add_pigcms_id,false,$otherParam);
                    }
                    // 上传百度AI 人脸库
                    if ($camera_count>0) {
                        // 直接调用
//                    D('House_face_img')->baidu_face_edit($village_info['village_id'], $village_info['uid']);
                        // 计划任务
                        D('House_face_img')->create_baidu_ai_face_plan($village_info['village_id'], 'baidu_face_edit', $village_info['uid']);
                    }
                }
                $d_house_village_user_bind->where($where)->setField('add_face_time', time());
                $this->returnCode(0, $now_village_bind);
            }else{
                $this->returnCodeError('绑定失败！');
            }
        } else {
            $this->returnCodeError('请提交数据！');
        }
    }

    //
    public function house_face_select() {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $now_village_bind= D('House_village_user_bind')->get_one_by_bindId($pigcms_id);
        if ($now_village_bind['type']!=0 && $now_village_bind['type']!=3) {
            $data = [
                'village_info' => [],
                'now_village_bind' => $now_village_bind,
            ];
            $this->returnCode(0, $data);
        }
        $d_house_village_user_bind = M('House_village_user_bind');
        $d_house_face_img = M('House_face_img');
        $where = array(
            'village_id' => $village_id,
            'parent_id' => $now_village_bind['pigcms_id'],
            'type' => array('NOT IN', array(0,3,4)),
            'status' => ['not in', [3,4]],
        );
        $village_info = $d_house_village_user_bind->where($where)->select();
        if ($village_info) {
            foreach ($village_info as &$item) {
                if ($item['uid']>0) {
                    $item['face_num'] = $d_house_face_img->where(array('uid' => $item['uid'], 'status'=>['in', [0,3]], 'img_url' => array('neq', '')))->count();
                } else {
                    $item['face_num'] = 0;
                }
                if ($item['face_num'] > 0) {
                    $item['is_bind_face'] = true;
                } else {
                    $item['is_bind_face'] = false;
                }
            }
        }
        if ($now_village_bind['uid']>0) {
            $now_village_bind['face_num'] = $d_house_face_img->where(array('uid' => $now_village_bind['uid'], 'status'=>['in', [0,3]], 'img_url' => array('neq', '')))->count();
        } else {
            $now_village_bind['face_num'] = 0;
        }
        if ($now_village_bind['face_num'] > 0) {
            $now_village_bind['is_bind_face'] = true;
        } else {
            $now_village_bind['is_bind_face'] = false;
        }
        $data = array(
            'village_info' => $village_info,
            'now_village_bind' => $now_village_bind,
        );
        $this->returnCode(0, $data);
    }

    /*重新同步数据到设备*/
    public function new_bind_face() {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $add_pigcms_id = I('add_pigcms_id', '');// 操作对象
        if (empty($add_pigcms_id)) {
            $this->returnCodeError('请上传操作对象！');
        }
        $now_village_bind= D('House_village_user_bind')->get_one_by_bindId($pigcms_id);
        $d_house_village_user_bind = M('House_village_user_bind');
        $where = array(
            'add_pigcms_id' => $add_pigcms_id,
        );
        $village_info = $d_house_village_user_bind->where($where)->find();
        if (empty($village_info['uid'])) {
            $this->returnCodeError('请先绑定为平台用户！');
        }
        if ($now_village_bind['type']!=0 && $now_village_bind['type']!=3 && $now_village_bind['pigcms_id']!=$pigcms_id) {
            $this->returnCodeError('操作对象有误！');
        }
        $otherParam = [
            'log_name' => 'userToDevicePlan',
            'logType' => 'user',
            'operator_type' => 'userBind',
            'operator_id' => $pigcms_id,
            'log_operator' => $now_village_bind['name']?$now_village_bind['name']:'住户_'.$pigcms_id,
            'log_phone' => $now_village_bind['phone']?$now_village_bind['phone']:'',
        ];
//                    D('House_village_face_door')->create_village_plan($village_info['village_id'],'house_user_face_device_info', $village_info['uid']);
        $info = D('House_face_img')->house_user_face_device_info($village_info['uid'],$add_pigcms_id,false,$otherParam);
        if($info && (!isset($info['err_msg']) || !$info['err_msg'])){
            $d_house_village_user_bind->where($where)->setField('add_face_time', time());
            $this->returnCode(0,'操作成功！');
        } elseif (isset($info['err_msg']) && $info['err_msg']) {
            exit(json_encode(array('errorCode'=>1001,'errorMsg'=>$info['err_msg'])));
        } else {
            $this->returnCodeError('没有可同步设备！');
        }
    }


    /*设置通知*/
    public function notice_family() {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $d_house_village_user_bind = M('House_village_user_bind');
        $d_house_village_face_notice = M('House_village_face_notice');
        // 即时查询新数据
        $now_village_bind = $d_house_village_user_bind->where(array('pigcms_id' => $pigcms_id))->find();

        $where = array();
        $where['village_id'] = $village_id;
        if (0==$now_village_bind['type'] || 3==$now_village_bind['type']) {
            $bind_id = $now_village_bind['pigcms_id'];
            $where['parent_id'] = $bind_id;
        } elseif (1==$now_village_bind['type'] && 1==$now_village_bind['relatives_type']) {
            $parent_info = $d_house_village_user_bind->where(array('pigcms_id'=> $now_village_bind['parent_id']))->find();
            $bind_id = $parent_info['pigcms_id'];
            $where['parent_id'] = $bind_id;
            $where['pigcms_id'] = array('neq', $now_village_bind['pigcms_id']);
        } else {
            $this->returnCodeError('当前您不能进行此操作！');
        }
        $where['type'] = ['not in', [0,3,4]];
        $where['status'] = ['not in', [3,4]];
        $info = $d_house_village_user_bind->where($where)->select();
        if ($info) {
            $is_all_notice = 0; // 全部通知
            foreach ($info as &$val) {
                $notice = $d_house_village_face_notice->where(array('notice_id' => $bind_id,'bind_id' => $val['pigcms_id']))->find();
                if (!$notice) {
                    // 默认通知
                    $notice = array(
                        'notice_id' => $bind_id,
                        'is_notice' => 0
                    );
                } elseif ($notice && 1==$notice['is_notice']) {
                    $is_all_notice = 1;
                }
                $val['notice'] = $notice;
            }
            $now_village_bind['is_all_notice'] = $is_all_notice;
        }

        $arr = array(
            'info' => $info,
            'now_village_bind' => $now_village_bind,
        );
        $this->returnCode(0, $arr);
    }

    /*设置通知*/
    public function notice_set() {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            $this->returnCode('20120004');
        }
        $d_house_village_user_bind = M('House_village_user_bind');
        $d_house_village_face_notice = M('House_village_face_notice');
        // 即时查询新数据
        $now_village_bind = $d_house_village_user_bind->where(array('pigcms_id' => $pigcms_id))->find();

        $where = array();
        $where['village_id'] = $village_id;
        $where['status'] = ['not in', [3,4]];
        if (0==$now_village_bind['type'] || 3==$now_village_bind['type']) {
            $bind_id = $now_village_bind['pigcms_id'];
            $where['parent_id'] = $bind_id;
        } elseif (1==$now_village_bind['type'] && 1==$now_village_bind['relatives_type']) {
            $parent_info = $d_house_village_user_bind->where(array('pigcms_id'=> $now_village_bind['parent_id']))->find();
            $bind_id = $parent_info['pigcms_id'];
            $where['parent_id'] = $bind_id;
            $where['pigcms_id'] = array('neq', $now_village_bind['pigcms_id']);
        } else {
            $this->returnCodeError('当前您不能进行此操作！');
        }
        if($_POST){
            if (empty($_POST['type'])) {
                $this->returnCodeError('参数错误！');
            }
            $set_data = array();
            if ('all'==trim($_POST['type'])) {
                if (1==intval($_POST['is_notice'])) {
                    $is_all_notice = 0;
                    $set_data['is_all_notice'] = true;
                } elseif (empty($_POST['is_notice'])) {
                    $is_all_notice = 1;
                    $set_data['is_all_notice'] = false;
                } else {
                    $is_all_notice = 0;
                    $set_data['is_all_notice'] = true;
                }
                if ($is_all_notice != $now_village_bind['is_all_notice']) {
                    $set = $d_house_village_user_bind->where(array('pigcms_id' => $now_village_bind['pigcms_id']))->setField('is_all_notice', $is_all_notice);
                } else {
                    $set = true;
                }
                $set_data['type'] = 'all';
            } else {
                $info = $d_house_village_user_bind->where($where)->field('pigcms_id')->select();
                $data['notice_id'] = $bind_id;
                $data['bind_id'] = intval($_POST['add_pigcms_id']);
                $key = $d_house_village_face_notice->where($data)->find();
                if (1==intval($_POST['is_notice'])) {
                    $is_notice = 0;
                } elseif (empty($_POST['is_notice'])) {
                    $is_notice = 1;
                } else {
                    $is_notice = 0;
                }
                if (!$key) {
                    $data['add_time'] = time();
                    $data['is_notice'] = $is_notice;
                    $set = $d_house_village_face_notice->data($data)->add();
                } else {
                    $data['last_time'] = time();
                    $data['id'] = $key['id'];
                    $data['is_notice'] = $is_notice;
                    $set = $d_house_village_face_notice->data($data)->save();
                }
                if ($set && 1==$is_notice && 0 == $now_village_bind['is_all_notice']) {
                    $d_house_village_user_bind->where(array('pigcms_id' => $now_village_bind['pigcms_id']))->setField('is_all_notice', 1);
                    $set_data['is_all_notice'] = false;
                } elseif ($info) {
                    // 查询绑定的通知人数 比对实际人数是否相等
                    $bind_notice = $d_house_village_face_notice->where(array('notice_id' => $bind_id, 'is_notice' => 0))->field('id')->select();
                    fdump($bind_notice,'$bind_notice');
                    fdump($info,'$info');
                    if (count($bind_notice)>0 && count($bind_notice)==count($info)) {
                        $set_data['is_all_notice'] = true;
                        if ($set && 0 != $now_village_bind['is_all_notice']) {
                            $d_house_village_user_bind->where(array('pigcms_id' => $now_village_bind['pigcms_id']))->setField('is_all_notice', 0);
                        }
                    } else {
                        $set_data['is_all_notice'] = false;
                    }
                }
                $set_data['type'] = 'single';
            }
            if (!$set) {
                $this->returnCodeError('操作失败！');
            }
            $this->returnCode(0, $set_data);
        } else {
            $this->returnCodeError('参数错误！');
        }
    }

    /*人脸识别门禁开门*/
    public function open_face_door() {
        if($this->_uid){
            $pigcms_id = I('pigcms_id', '');//房间号
            if (empty($pigcms_id)) {
                $this->returnCode('20120004');
            }
            $d_house_village_user_bind = M('House_village_user_bind');
            // 即时查询新数据
            $now_village_bind = $d_house_village_user_bind->where(array('pigcms_id' => $pigcms_id))->find();
            $is_owner = true;
            if ($now_village_bind['uid']!=$this->_uid) {
                $is_owner = false;
            }
            if ($now_village_bind['type'] == 1 || $now_village_bind['type'] == 2) {
                $info = $d_house_village_user_bind->where(array('pigcms_id' => $now_village_bind['parent_id']))->field('property_price, property_endtime')->find();
                $now_village_bind['property_endtime'] = $info['property_endtime'];
            }

            $userTimes =  D('House_village_user_bind')->getUserEndTime($now_village_bind['pigcms_id']);
            $dayTimes = strtotime(date('y-m-d', time()));
            if (isset($userTimes['propertyEndTime'])&&$userTimes['propertyEndTime']&&$userTimes['propertyEndTime']<$dayTimes) {
                $this->returnCodeError('您的权限已到期，请联系物业管理人员！');
            }
            $device_id = I('device_id', 0, 'intval');
            if (empty($device_id)) {
                $this->returnCodeError('缺少开门设备id');
            }
            $d_house_face_device = M('House_face_device');
            $device_face_info = $d_house_face_device->where(array('device_id' => $device_id))->find();

            if ($device_face_info['device_status']!=1) {
                $this->returnCodeError('当前设备异常，请联系物业检查网络');
            }
            // 判断是A1/A2/A3 分别开门
            if (1==$device_face_info['device_type']) {
                $d_open_face = D('House_face_img');
                $params = array(
                    'pigcms_id' => $pigcms_id
                );
                try {
                    $data = $d_open_face->open_a1_face_door($device_face_info['device_id'],$device_face_info['device_sn'],$params);
                }catch (Exception $e) {
                    fdump('line:>>>>>>>>>>>>>>>>>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    fdump($e->getMessage(),'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    $this->returnCodeError('开门失败');
                }
            } elseif (2==$device_face_info['device_type']) {
                try {
                    $data = D('House_village_face_door')->sendOpendoor($pigcms_id,'pigcms_id',$device_face_info['device_sn']);
                }catch (Exception $e) {
                    fdump('line:>>>>>>>>>>>>>>>>>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    fdump($e->getMessage(),'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    $this->returnCodeError('开门失败');
                }
                if ($data['code']==0) {
                    if (!$data['msg']) {
                        $data['msg'] = '开门失败';
                    }
                    fdump('line:>>>>>>>>>>>>>>>>>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    fdump($data,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    $this->returnCodeError($data['msg']);
                }
            } elseif(3==$device_face_info['device_type'])  {
                try {
                    $data = D('House_village_face_door')->send_open_a3_door($device_id,$pigcms_id,'pigcms_id',$is_owner,$this->_uid);
                }catch (Exception $e) {
                    fdump('line:>>>>>>>>>>>>>>>>>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    fdump($e->getMessage(),'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);

                    $info = D('House_village_face_door')->get_a3_device($device_id);
                    if (!$info || !$info['data']['online']) {
                        $this->returnCodeError('当前设备异常，请联系物业检查网络');
                    } else {
                        $this->returnCodeError('开门失败');
                    }
                }
                if ($data['code']==0) {
                    if (!$data['msg']) {
                        $data['msg'] = '开门失败';
                    }
                    fdump('line:>>>>>>>>>>>>>>>>>>>>>>'.__LINE__,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    fdump($data,'api/log/'.date('Ymd').'/open_face/open_face_door_err',true);
                    $this->returnCodeError($data['msg']);
                }
                hook::hook_exec('house_cost_notice',array('bind_id'=>$pigcms_id));
            } elseif(5==$device_face_info['device_type'] || 6==$device_face_info['device_type'])  {
                $info = D('Face_door_a5_service')->getEquipmentInfo($device_face_info['device_sn']);
                if($info['deviceStatus'] != 1 ){
                    $data['msg'] = '当前设备异常，请联系物业检查网络';
                    $this->returnCodeError($data['msg']);
                }
                $data = D('Face_door_a5_service')->remoteOpen($device_face_info['device_sn']);
                if($data['code'] == 200 || $data==true){
                    D('Face_door_a5_service')->openDoor($device_face_info['device_sn'],$pigcms_id);
                    $this->returnCodeError('开门成功');
                }else{
                    D('Face_door_a5_service')->openDoor($device_face_info['device_sn'],$pigcms_id,1);
                    $this->returnCodeError('开门失败');
                }
            } elseif (7==$device_face_info['device_type']) {
                if ($is_owner) {
                    $operator_type = 0;
                } else {
                    $operator_type = 2;
                }
                $msg = [
                    'operator_type' => $operator_type,
                    'operator_id' => $pigcms_id,
                ];
                $data = D('Face_door_a7_service')->face_a7_open_door_record($device_face_info['device_id'],$pigcms_id,$msg,$device_face_info['village_id'], $device_face_info);
                if($data['code'] == 200){
                    if (!$data['msg']) {
                        $data['msg'] = '开门失败';
                    }
                    $this->returnCodeError($data['msg']);
                } else {
                    $this->returnCode(0, ['device_id'=> $device_id,'msg' =>'开门成功！']);
                }
            } elseif (8==$device_face_info['device_type']){
                $res = D('Face_local_area_device')->openDoor($device_id,$pigcms_id);
                if($res){
                    $this->returnCode(0, ['device_id'=> $device_id,'msg' =>'开门命令已经下发请等待开门']);
                }else{
                    $this->returnCodeError('开门失败');
                }
            } elseif (4==$device_face_info['device_type']) {
                $data = D('Face_door_a4_service')->deviceA4Unlock($device_face_info['device_id'],$pigcms_id,0,$device_face_info,$is_owner,$this->_uid);
                if($data['code'] == 0){
                    $info = D('Face_door_a4_service')->getA4Device($device_face_info['device_id']);
                    if (!$info || !$info['online']) {
                        $this->returnCodeError('当前设备异常，请联系物业检查网络');
                    }
                    if (!$data['msg']) {
                        $data['msg'] = '开门失败';
                    }
                    $this->returnCodeError($data['msg']);
                } else {
                    $this->returnCode(0, ['device_id'=> $device_id,'msg' =>'开门成功！']);
                }
            } elseif (21==$device_face_info['device_type']) {
                $data = D('Face_door_d1_service')->d1_send_open($device_face_info['device_id'],$pigcms_id,$device_face_info);
                if($data['code'] == 200){
                    $this->returnCodeError('开门失败');
//                    if (!$data['msg']) {
//                        $data['msg'] = '开门失败';
//                    }
//                    $this->returnCodeError($data['msg']);
                } else {
                    $this->returnCodeError('开门成功');
                }
            }elseif(22 == $device_face_info['device_type']){
                $res = D('Face_door_card_service')->openDoor($device_face_info['device_id'],$now_village_bind);
                if(!$res){
                    $data['msg'] = '开门失败';
                    $this->returnCodeError($data['msg']);
                }
//                else {
//                    $this->returnCode(0, ['device_id'=> $device_id,'msg' =>'开门命令已经下发请等待开门']);
//                }
                $this->returnCodeError('开门成功');
            }elseif (61==$device_face_info['device_type']) {
                /**
                 * todo A185开闸
                 */
                $a185 = D('Face_a185_request_record');
                $res=$a185->a185_gpio($device_face_info['device_id'],$device_face_info['village_id'],$pigcms_id);
                fdump($device_face_info,'api/log/'.date('Ymd').'/d3/a185_gpio',true);
            } elseif (23==$device_face_info['device_type']) {
                /**
                 * todo d3开闸
                 */
                $d3 = D('Face_d3_request_record');
                $res=$d3->d3_gpio($device_face_info['device_id'],$device_face_info['village_id'],$pigcms_id);

                if($res['error'] > 0){
                    $data['msg'] = '开门失败';
                    $this->returnCodeError($data['msg']);
                }
                $this->returnCodeError('开门成功');
            }
            elseif (24==$device_face_info['device_type']) {
                /**
                 * todo d4开门
                 */
                $d3 = D('Face_d4_request_record');
                $res=$d3->d4_gpio($device_face_info['device_id'],$device_face_info['village_id'],$pigcms_id);
                if($res['error'] > 0){
                    $data['msg'] = '开门失败';
                    $this->returnCodeError($data['msg']);
                }
                $this->returnCodeError('开门成功');
            }elseif (88 == $device_face_info['device_type']){
                //todo 大华远程开门
                $authInfo = invoke_v20_service('\app\community\model\service\DaHuaService/getToken');
                $authInfo = $authInfo['data']['retval'];
                $res = invoke_v20_service('\app\community\model\service\DaHuaService/getDoorDevice', ['authInfo'=>$authInfo,'deviceName'=>$device_face_info['device_name'],'deviceIp'=>$device_face_info['device_ip']]);
                $res = $res['data']['retval'];
                fdump_api(['获取$res=='.__LINE__,$res],'dahua/open_face_door',1);
                $channelCodeList = [];
                if($res['success'] == true){
                    $data = $res['data']['pageData'][0]['accessControlChannelList'];
                    foreach ($data as $v){
                        $channelCodeList[] = $v['channelCode'];
                    }
                }
                fdump_api(['获取$channelCodeList=='.__LINE__,$channelCodeList],'dahua/open_face_door',1);
                if($channelCodeList){
                    $res = invoke_v20_service('\app\community\model\service\DaHuaService/openDoor', ['authInfo'=>$authInfo,'channelCodeList'=>$channelCodeList]);
                    $res = $res['data']['retval'];
                    fdump_api(['openDoor返回=='.__LINE__,$res],'dahua/open_face_door',1);
                    if($res['success'] == true){
                        D('Face_door_a5_service')->openDoor($device_face_info['device_sn'],$pigcms_id);
                        $this->returnCodeError('开门成功');
                    }
                }
                D('Face_door_a5_service')->openDoor($device_face_info['device_sn'],$pigcms_id,1);
                $data['msg'] = '开门失败';
                $this->returnCodeError($data['msg']);
            }
            elseif (29==$device_face_info['device_type']){
                // 朵普云对讲
                $res = invoke_v20_service('\app\community\model\service\CloudIntercomService/openDoor',[$device_face_info['village_id'],$device_face_info['device_sn']]);
                if($res['retval']['code'] > 0){
                    $data['msg'] = '开门失败';
                    $this->returnCodeError($data['msg']);
                }
                $this->returnCodeError('开门成功');
            }
            $this->returnCode(0, $device_id);

        } else {
            $this->returnCode('20090009');
        }
    }

    public function house_worker()
    {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $where_user_bind = array(
            'type'=>4,
            'uid'=>$this->_uid,
            'village_id'=>$village_id,
            'status'=>['not in', [3,4]]
        );
        $user_bind = D('House_village_user_bind')->where($where_user_bind)->find();
        if(empty($user_bind)){
            $this->returnCode('20090248');
        }


        $house_worker = D('House_worker')->where(array('phone'=>$user_bind['phone'],'village_id'=>$village_id,'is_del'=>0))->find();
        if(empty($house_worker)){
            $this->returnCode('20090248');
        }
        $arr = [];
        $base_url = D('House_village')->base_url;
        $menus_list = array();
        //判断是否有我的应用
        $where_bind = array(
            'from'=>0,
            'use_id'=> $village_id,
            'status' => 0
        );
        $house_village = M('House_village')->where(array('village_id'=>$village_id))->find();
        if ($house_village['property_id']>0) {
            $where_bind['use_id'] =  $house_village['village_id'];
        }
        $application_arr = M('Application_bind')->where($where_bind)->getField('application_id',true);
        //获取购买功能套餐包含的功能应用
        $package_order_data = D('PrivilegePackage')->getPackageContent($house_village['property_id']);
        $content_id = $package_order_data['content'];
        if (empty($application_arr)) {
            $arr['application_arr'] = (object)[];

            $arr['menus_list'] = [];
        }else{
            $arr['application_arr'] = $application_arr;

            if(in_array('23',$application_arr)){

                $qrcode_person = M('Wisdom_qrcode_person')->where(array('uid'=>$house_worker['wid']))->find();

                if($qrcode_person && in_array('20',$content_id)){//购买的功能套餐包含智慧二位码显示
                    $menus_list[] = array(
                        'title' => '智慧二维码',
                        'url'=>$this->config['site_url'] . $base_url . 'pages/village/smartQRcode/taskList',
                    );
                }
                $arr['menus_list'] = $menus_list;
            }
            //2020/8/24 start 新增 查询是否添加收费管理
            $is_open_pay_management = D('House_menu_new')->getPayCostAppIsUsable($village_id);
            //2020/8/24 end
            if(in_array('9',$application_arr)) {
                $read_person = M('Meter_read_person')->where(array('uid' => $house_worker['wid'], 'village_id' => $village_id))->find();
                if ($read_person && $is_open_pay_management && in_array('14',$content_id)) {//购买的功能套餐包含移动抄表显示
                    $menus_list[] = array(
                        'title' => '移动抄表',
                        'url' => $this->config['site_url'] . $base_url . 'pages/village/mobileMeterReading/selectRoomy',
                    );
                }

                $arr['menus_list'] = $menus_list;
            }
            if(empty($menus_list)){
                $arr['menus_list'] = [];
            }
        }



        $this->returnCode(0,$arr);
    }



    public function get_house_village()
    {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }

        $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        $arr = [];
        if(empty($house_village)){
            $arr['get_house_village'] = array(
                'village_id'=>0,
                'village_address'=>'',
                'village_name'=>'',
            );
        } else {
            $arr['get_house_village'] = array(
                'village_id'=>$house_village['village_id'],
                'village_address'=>$house_village['village_address'],
                'village_name'=>$house_village['village_name'],
            );
        }
        $this->returnCode(0,$arr);
    }

    public function tel_info() {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
//        $pigcms_id = I('pigcms_id', '');//房间号
////        if (empty($pigcms_id)) {
////            $this->returnCode('20120004');
////        }
        $d_house_village = M('House_village');
        $tel_alarm_phone = $d_house_village->where(array('village_id' => $village_id))->getField('touch_alarm_phone');
        $arr = array(
            'tel_alarm_phone' => $tel_alarm_phone
        );
        $this->returnCode(0, $arr);
    }



    public function tel_alarm_phone() {
        $village_id = I('village_id');
        $arr = array();
        if (empty($village_id)) {
            fdump_api(['缺少小区id'.__LINE__,$_GET,$_POST],'tel_alarm_phone/tel_alarm_phone_err_log',1);
            // 不传参数 依旧不返回报错
            $this->returnCode(0, $arr);
        }
        $pigcms_id = I('pigcms_id', '');//房间号
        if (empty($pigcms_id)) {
            if (empty($this->_uid)) {
                // 未登陆 依旧不返回报错
                fdump_api(['未登陆'.__LINE__,$_GET,$_POST],'tel_alarm_phone/tel_alarm_phone_err_log',1);
                $this->returnCode(0, $arr);
            }
            $where = [
                'type'=>['in',[0,1,2,3]],
                'village_id' => $village_id,
                'uid' => $this->_uid,
                'status' => ['not in', [3,4]]
            ];
            $pigcms_id = M('House_village_user_bind')->where($where)->order('type ASC')->getField('pigcms_id');
            if (empty($pigcms_id)) {
                // 不传参数 依旧不返回报错
                fdump_api(['拿不到身份信息'.__LINE__,$_GET,$_POST,$this->_uid,M('House_village_user_bind')->_sql(),M('House_village_user_bind')->getDbError()],'tel_alarm_phone/tel_alarm_phone_err_log',1);
                $this->returnCode(0, $arr);
            }
        }
        $lock_key = $key = 'houseAlarmPhone_'.$this->_uid;
        $add = [
            'businessKey' => $lock_key,
            'businessId' => $pigcms_id,
            'lockTime' => time(),
        ];
        $lockMsgId = M('house_lock_msg')->add($add);
        if (!$lockMsgId) {
            $this->returnCode(0, []);
        }
        $host = C('REDIS_HOST');
        $port = C('REDIS_PORT');
        $pass = C('REDIS_AUTH');
        if ($host && $port && $pass) {
            $redis = new Redis();
            $redis->pconnect($host, $port);
            $redis->auth($pass); //密码验证
            $is_lock = $redis->setnx($lock_key, 1); // 加锁
            if($is_lock == true){ // 获取锁权限
                // 第一次触发
            }else{
                fdump(['连续重复点击了一键报警'.__LINE__,$_POST,$_SESSION[$key],$this->_uid,$pigcms_id],'tel_alarm_phone/tel_alarm_phone_err_log',true);
                // 防止死锁
                if($redis->ttl($lock_key) == -1){
                    $redis->expire($lock_key, 1);
                }
                $this->returnCodeOk(array());
            }
        }
        if ($_SESSION[$key]) {
            fdump(['连续重复点击了一键报警'.__LINE__,$_POST,$_SESSION[$key],$this->_uid,$pigcms_id],'tel_alarm_phone/tel_alarm_phone_err_log',true);
            // 防止死锁
            if($redis && $redis->ttl($lock_key) == -1){
                $redis->expire($lock_key, 1);
            }
            $this->returnCode(0, []);
        }
        $d_house_village_user_bind = M('House_village_user_bind');
        $d_house_worker = M('House_worker');
        $where = array(
            'pg.village_id' => $village_id,
            'pg.section_status' => 4,   // 只查询安保部门
            'pg.is_del' => 0,
            'pg.status' => 1,
            'hw.status' => 1,
            'hw.is_del' => 0
        );
        $field = 'hw.wid, hw.phone, hw.openid, hw.nickname, hw.qy_id, hw.qy_status';
        $security_list = $d_house_worker->join('as hw LEFT JOIN '.C('DB_PREFIX').'property_group as pg ON hw.department_id=pg.id')->field($field)->where($where)->select();
        if (empty($security_list)) {
            fdump_api(['没有对应工作人员 依旧不返回报错'.__LINE__,$_GET,$_POST,$where,$security_list],'tel_alarm_phone/tel_alarm_phone_err_log',1);
            //没有对应工作人员 依旧不返回报错
            $this->returnCode(0, $arr);
        }

        $long = I('long','');
        $lat = I('lat','');
        $area_detail = ''; // 处理详细地址
        if ($lat && $long) {
            $area_info = D('Area')->cityMatching($lat, $long);
            if ($area_info && $area_info['area_info']) {
                $province_name = $area_info['area_info']['province_name'];
                $city_name = $area_info['area_info']['city_name'];
                $district_name = $area_info['area_info']['area_name'];
            }
            if ($area_info && $area_info['address_addr']) {
                $address_addr = $area_info['address_addr'];
                $address_name = $area_info['address_name'];
            }
            if ($address_addr) {
                $area_detail = $address_addr . $address_name;
            } elseif ($province_name || $city_name || $district_name) {
                $area_detail = $address_addr . $address_name;
            }
        }
        // 获取用户信息
        $bind_field = 'pigcms_id, usernum, name, phone, type, relatives_type, village_id, floor_id, vacancy_id, parent_id';
        $user = $d_house_village_user_bind->where(array('pigcms_id' => $pigcms_id))->field($bind_field)->find();
        if (empty($user)) {
            fdump_api(['对应用户信息没有 依旧不返回报错'.__LINE__,$_GET,$_POST,$user,$d_house_village_user_bind->_sql(),$d_house_village_user_bind->getDbError()],'tel_alarm_phone/tel_alarm_phone_err_log',1);
            //对应用户信息没有 依旧不返回报错
            $this->returnCode(0, $arr);
        }
        // 处理用户信息
        if (!$area_detail) {
            // 如果没有记录单元和房间且存在上级业主，查询业主的信息
            if (($user['floor_id']<=0 || $user['vacancy_id']<=0) && $user['parent_id']>0) {
                $user_parent = $d_house_village_user_bind->where(array('pigcms_id' => $user['parent_id']))->field($bind_field)->find();
                if ($user_parent['floor_id']<=0 || $user_parent['vacancy_id']<=0) {
                    fdump_api(['父级没有信息'.__LINE__,$_GET,$_POST,$user_parent],'tel_alarm_phone/tel_alarm_phone_err_log',1);
                    //对应用户信息没有 依旧不返回报错
                    $this->returnCode(0, $arr);
                }
                $user_detail = D('House_village')->get_single_floor_room($user_parent['single_id'],$user_parent['floor_id'],$user_parent['layer_id'],$user_parent['vacancy_id'],$village_id);
                if (!$user_detail) {
                    $user_detail = $user_parent['address'];
                }
            } else {
                $user_detail = D('House_village')->get_single_floor_room($user['single_id'],$user['floor_id'],$user['layer_id'],$user['vacancy_id'],$user);
                if (!$user_detail) {
                    $user_detail = $user['address'];
                }
            }
        }
        $model = new templateNews(C('config.wechat_appid'), C('config.wechat_appsecret'));
        $href = '';
        $first = "{$user['name']}触发了一键报警按钮";
        $keyword1 = "姓名：{$user['name']}；电话：{$user['phone']}";
        if ($area_detail) {
            $keyword2 = "当前所处位置：{$area_detail}";
        } elseif ($user_detail) {
            $keyword2 = "居住位置：{$user_detail}";
        } else {
            $keyword2 = '';
        }
        $remark = '请尽快确认业主安全';
        foreach ($security_list as $val) {
//            $data = array(
//                'tempKey' => 'OPENTM400166399',
//                'dataArr' => array(
//                    'href' => $href,
//                    'wecha_id' => $val['openid'],
//                    'first' => $first,
//                    'keyword1' => $keyword1,
//                    'keyword2' =>$keyword2,
//                    'keyword3' => date("Y年m月d日 H:i"),
//                    'remark' => $remark
//                )
//            );
//            $token_info = D('Property_group')->send_msg('work', $val['wid'], $data, $token_info);
            if ($val['openid']) {
                $model->sendTempMsg('OPENTM400166399',
                    array(
                        'href' => $href,
                        'wecha_id' => $val['openid'],
                        'first' => $first,
                        'keyword1' => $keyword1,
                        'keyword2' => $keyword2,
                        'keyword3' => date("Y年m月d日 H:i"),
                        'remark' => $remark
                    )
                );
            } else {
                fdump_api(['推送对象未授权微信'.__LINE__,$_GET,$_POST,$val],'tel_alarm_phone/tel_alarm_phone_err_log',1);
            }
        }
        $arr = $security_list;
        $_SESSION[$key] = null;
        if($is_lock == true){ // 获取锁权限
            $redis->del($lock_key);
        }
        $this->returnCode(0, $arr);

    }
    //老板本停车优惠券（废弃）
    public function park_coupon_infos()
    {
//        $this->_uid = 1358722;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $arr = array();
        $park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
        if($park_config){
            $arr['receive_coupon_fee'] = $park_config['receive_coupon_fee'];
        }
        $dataList = array();
        $park_coupon_list = M('House_village_park_coupon')->where(array('user_id'=>$this->_uid,'village_id'=>$village_id))->select();
        if(empty($park_coupon_list)){
            $dataList = [];
        }
        foreach($park_coupon_list as $k=>$v){
            $list = array();
            $list['car_number'] = $v['car_number'];
            $dataList[] = $list;
        }
        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);

    }
    //新版本停车优惠券
    public function park_coupon_info()
    {
//        $this->_uid = 1358722;
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id');
       /* if (empty($village_id)) {
            $this->returnCode('30000001');
        }*/
        $coupons_id = I('coupons_id');
        if(!$coupons_id){
            $this->returnCodeError('传参异常');
        }
        $arr = array();
//        $park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
//        if($park_config){
//            $arr['receive_coupon_fee'] = $park_config['receive_coupon_fee'];
//        }
        $coupons_info = D('Park_shop_coupons')->where(['id'=>$coupons_id])->find();
        if($coupons_info){
            $arr['receive_coupon_fee'] = $coupons_info['free_money'];
            $arr['coupons_id'] = $coupons_id;
        }else{
            $this->returnCodeError('优惠券不存在');
        }

        $dataList = array();
        $park_coupon_list = M('House_village_park_coupon')->where(array('user_id'=>$this->_uid,'village_id'=>$coupons_info['village_id']))->order('`id` DESC')->select();
        if(empty($park_coupon_list)){
            $dataList = [];
        }
        foreach($park_coupon_list as $k=>$v){
            $list = array();
            $list['car_number'] = $v['car_number'];
            $dataList[] = $list;
        }
        $dataList = array_unique($dataList, SORT_REGULAR);	//二维数组去重
        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);

    }
    /**
     * 领取优惠券
     */
    public function park_coupon_add()
    {
        if (empty($this->_uid)) {
            $this->returnCode('20000009');
        }
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
        if($park_config &&$park_config['park_sys_type']!='D3'){
            //判断小区有没有对接停车主机，若未对接则报错。
            $park_system = M('Park_system')->where(['park_id'=>$village_id])->find();
            if(empty($park_system)){
                $this->returnCodeError('系统尚未对接停车场，无法领取优惠券。请联系管理员');
            }
        }

        //2021/1/26 优惠券改版 start
        $coupons_id = I('coupons_id');
        $random_code = I('random_code');
        if(!$coupons_id){
            $this->returnCodeError('传参异常');
        }
        //2021/1/26 优惠券改版 end
        if(empty(I('car_number'))){
            $this->returnCodeError('车牌号不能为空!');
        }
        $car_number = I('car_number','','trim');

        $where['car_number'] = $car_number;
        $where['is_use'] = 0;
        $start_time = strtotime(date('Y-m-d',time()));
        $end_time = strtotime(date('Y-m-d',time()).' 23:59:59');
        $where['add_time'] = array('between',array($start_time,$end_time));
        $park_coupon_list = M('House_village_park_coupon')->where($where)->find();
        if($park_coupon_list){
            $this->returnCodeError('你已经领过了,不能重复领取!');
        }
        //2021/1/26 优惠券改版 start
//        $park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
//        if($park_config){
//            $data['money'] = $park_config['receive_coupon_fee'];
//        }else{
//            $data['money'] = 0.00;
//        }
        $coupons_info = D('Park_shop_coupons')->where(['id'=>$coupons_id])->find();
        if($coupons_info){
            if($coupons_info['status'] == 2) {//动态码
                if ($coupons_info['random_code'] != $random_code) {
                    $this->returnCodeError('该码已失效!');
                    die;
                }
            }
            $data['money'] = $coupons_info['free_money'];
            $data['coupons_id'] = $coupons_id;
        }else{
            $data['money'] = 0.00;
            $this->returnCodeError('该码已失效!');
            die;
        }
        if($coupons_info['residue_num']<=0 || ($coupons_info['num']-$coupons_info['buy_num'])<=0 ){
            $this->returnCodeError('暂无优惠券可领取!');
            die;
        }
        //2021/1/26 优惠券改版 end
        $in_park = M('In_park')->where(array('car_number'=>$car_number,'is_paid'=>0))->order('id desc')->find();

        $data['car_number'] = $car_number;
        $data['user_id'] = $this->_uid;
        $data['add_time'] = time();
        $data['is_download'] = 0;//未下发
        $data['is_use'] = 0;//未使用
        $data['village_id'] = $village_id;
        $data['ticket_id'] = createRandomStr(15);
        $data['park_sys_type']=$park_config['park_sys_type'];
        $park_coupon_id = M('House_village_park_coupon')->data($data)->add();
        if($park_coupon_id){
            //模拟进入停车队列数据
            $house_village = M('House_village')->where(['village_id'=>$village_id])->field('village_name,property_id')->find();
            $property_id=0;
            $village_name='';
            if($house_village){
                $village_name=$house_village['village_name'];
                $property_id=$house_village['property_id'];
            }
            $json_data['service_name'] = 'deliver_ticket';
            $json_data['ticket_id'] = $data['ticket_id'];
            $json_data['create_time'] = $data['add_time'];
            $json_data['limit_day'] = strtotime(date('Y-m-d',time()).' 23:59:59');
            $json_data['money'] = $data['money'];
            $json_data['duration'] = '';
            $json_data['car_number'] = $car_number;
            $json_data['ticket_unit'] = '';
            $json_data['discount'] = '';
            $json_data['ticket_type'] = 0;//0表示减免停车金额,
            $json_data['remark'] = '';
            $json_data['shop_name'] = $village_name ? $village_name : '';
            $json_data['time_range'] = 0;
            $json_data['park_id'] = $park_system['park_id'];
            $json_data['fix_code_name'] = '';
            $json_data['starttime'] = '';
            $json_data['endtime'] = '';
            $json_data['startdate'] = '';
            $json_data['enddate'] = '';
            $json_data['active_start_time'] = '';
            $json_data['active_end_time'] = '';
            $json_data['buy_money'] = '';
            $json_data['shop_id'] = $village_id;
            if($in_park){
                $json_data['have_order'] = 1;
                $json_data['order_id'] = $in_park['order_id'];
            }else{
                $json_data['have_order'] = 0;
                $json_data['order_id'] = '';
            }

            $post_data['unserialize_desc'] = serialize($json_data);
            $post_data['park_id'] = $park_system['park_id'];
            $post_data['token'] = $park_system['token'];
            $post_data['service_name'] = 'deliver_ticket';
            $post_data['ticket_id'] = $json_data['ticket_id'];
            $post_data['car_number'] = $car_number;
            $post_data['order_id'] = $in_park['order_id'] ? $in_park['order_id'] : 0;
            $post_data['create_time'] = time();
            $post_data['ticket_id'] = $data['ticket_id'];
            $post_data['village_id'] = $village_id;

            $res = M('Park_total_record')->data($post_data)->add();//优惠券下发
            if($res){

                //如果车在场内，记录下券ID
                if($in_park){
                    M('In_park')->where(['id' => $in_park['id']])->data(['coupon_id' => $park_coupon_id])->save();
                }

                M('House_village_park_coupon')->where(array('id'=>$park_coupon_id))->data(array('is_download'=>1))->save();
                // 一旦领取了该优惠券  原来的优惠券全部置为已使用
                $where_no_use['car_number'] = $car_number;
                $where_no_use['is_use'] = 0;
                $where_no_use['is_download'] = 1;
                $where_no_use['village_id'] = $village_id;
                $where_no_use['user_id'] = $this->_uid;
                $where_no_use['id'] = array('neq', $park_coupon_id);
                $data_no_use = [
                    'is_use' => 1,
                    'use_time' => time()
                ];
                M('House_village_park_coupon')->where($where_no_use)->data($data_no_use)->save();
                $data_no_use_record = [
                    'status' => 2,
                    'car_number' => $car_number,
                    'park_id' => $village_id,
                    'service_name' => 'deliver_ticket',
                    'token' => $park_system['token']
                ];
                M('Park_total_record')->data($data_no_use_record)->setField('status', 1);

                //2021/1/26 优惠券改版 start 领取成功后修改随机码
                D('House_village_park_coupons')->receiveParkCar($coupons_id);
                //2021/1/26 优惠券改版 end

                //向用户发送优惠券模板消息
                $now_user = D('User')->get_user($this->_uid);
                if ($now_user['openid']) {
                    $model = new templateNews(C('config.wechat_appid'), C('config.wechat_appsecret'));
                    $model->sendTempMsg('OPENTM400166399',
                        array(
                            'href' => $this->config['site_url'] . D('House_village')->base_url,
                            'wecha_id' => $now_user['openid'],
                            'first' => '停车优惠券领取成功通知',
                            'keyword1' => '车牌号（' . $car_number . '）',
                            'keyword2' => '立减' . getFormatNumber($data['money']) . '元优惠',
                            'keyword3' => date("Y年m月d日 H:i"),
                            'remark' => '车辆出场可直接抵扣优惠金额'
                        ),0,$property_id,1
                    );
                }


                $this->returnCodeOk('领取成功!');
            }else{
                $this->returnCodeError('领取失败!');
            }
        }else{
            $this->returnCodeError('领取失败!!');
        }

    }

    //临时车支付页面
    public function park_pay_order_info()
    {
        $dataList = [];
        if($this->_uid){
            $parking_car = M('Temp_park_log')->where(array('user_id'=>$this->_uid))->group('car_number')->order('`id` DESC')->limit(6)->select();
            if($parking_car){
                foreach($parking_car as $vv){
                    $dataList[] = $vv['car_number'];
                }
            }
        }
        $arr['dataList'] = $dataList;
        $this->returnCode(0, $arr);
    }

    public function park_pay_order()
    {

        if (empty($this->_uid)) {
            //临时用户特殊处理
            if(empty($_POST['tmp_ticket'])){
                $this->returnCode('20000009');
            }
            $info = ticket::get($_POST['tmp_ticket'], $this->DEVICE_ID, true);
            if ($info) {
                $this->_uid = 900000000 + $info['uid'];
            }
            if (empty($this->_uid)) {
                $this->returnCode('20000009');
            }
        }

        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
        if(!$park_config || $park_config['park_versions'] != 2){
            fdump_api(['智慧停车功能已停用,请联系停车场人员配置'.__LINE__,$park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
            $this->returnCodeError('智慧停车功能已停用,请联系停车场人员配置!');
        }
        // 如果车牌号为空  且 判断依据 spread=1 为预付   spread=2 为直付
        $car_number = I('car_number', '', 'trim');
        $spread = I('spread', '', 'intval');
        $data = [];
        $data['car_number'] = $car_number;
        $data['spread'] = $spread;

        $village_park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
        fdump_api([$village_park_config,$village_id,$spread],'park_pay_order_0411',1);
        if (2==$village_park_config['park_versions'] && 'D1'==$village_park_config['park_sys_type']) {
           if (!$car_number) {
               fdump_api(['请填写车牌号'.__LINE__,$park_config,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
               $this->returnCodeError('请填写车牌号!');
           }
            $param = [
                'car_number' => $car_number
            ];
            $msg = D('ParkService')->queryOrderPrice($village_id, $param);
            if ($msg['error']) {
                fdump_api(['错误'.__LINE__,$msg, $param,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError($msg['msg']);
            }
            $data['query_order_no'] = $msg['query_order_no'];
            $this->returnCode(0, $data);

        }
        elseif (2==$village_park_config['park_versions'] && 'D3'==$village_park_config['park_sys_type']) {
            if ($spread==2){
                $channel_id = I('channel_id','0', 'trim');
                $channel_info = M('Park_passage')->where(array('village_id'=>$village_id,'channel_number'=>$channel_id,'status'=>1,'park_sys_type'=>'D3'))->find();
   fdump_api([$channel_info],'park_pay_order_0411_2',1);

                if(empty($channel_info)){
                    fdump_api(['出场设备信息不存在'.__LINE__,$channel_info,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                    $this->returnCodeError('出场设备信息不存在!');
                }else{
                    $visitor_info = D('House_village_visitor')->where(['village_id'=>$village_id,'uid'=>$this->_uid,'_string'=>'car_id is not null and car_id <> ""'])->order('id DESC')->select();
                    fdump_api([$visitor_info,$car_number],'park_pay_order_0411_2',1);
                    //获取设备推送的车牌信息
                    if(!$car_number){
                        $where_log = [];
                        $where_log['channel_id']=$channel_info['device_number'];
                        $where_log['park_type']=2;
                        $time_condition = " add_time >= " . (time() - 300) . ' AND  add_time <=' . (time() + 180) ;
                        $where_log['_string']=$time_condition;
                        $log_info1 = D('Park_plateresult_log')->where($where_log)->order('id DESC')->find();
                        $data['query_order_no']='';
                        if(!empty($log_info1)){
                            $msg = D('ParkService')->queryOrderPriceD3($village_id,$log_info1['car_number'],$this->_uid,$spread,$channel_info['device_number']);
                            if ($msg['error']) {
                                fdump_api(['错误'.__LINE__,$msg, $log_info1['car_number'],$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                                $this->returnCodeError($msg['msg']);
                            }
                            fdump_api([$log_info1,$msg],'park_pay_order_0411_2',1);
                            $data['query_order_no'] = $msg['query_order_no'];

                        }else{
                            if (empty($this->_uid)){
                                $this->returnCode('20000009');
                            }
                            $msg = D('ParkService')->queryOrderPriceD3($village_id,'',$this->_uid,$spread,$channel_info['device_number']);
                            if ($msg['error']) {
                                fdump_api(['错误'.__LINE__,$msg, $log_info1['car_number'],$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                                $this->returnCodeError($msg['msg']);
                            }
                            fdump_api([$log_info1,$msg],'park_pay_order_0411_2',1);
                            $data['query_order_no'] = $msg['query_order_no'];
                        }
                        fdump_api([$data],'park_pay_order_0411_2',1);
                        if(empty($data['query_order_no'])){
                            fdump_api(['未获取到车辆出场信息'.__LINE__,$data,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                            $this->returnCodeError('未获取到车辆出场信息!');
                        }
                    }
                    elseif (empty($visitor_info)&&!$car_number){
                        fdump_api(['临时车信息不存在,若为已到期月租车辆请先到物业缴费'.__LINE__,$visitor_info,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                        $this->returnCodeError('请填写车牌号!');
                       // $this->returnCodeError('临时车信息不存在,若为已到期月租车辆请先到物业缴费!');
                    }elseif(!empty($car_number)){
                        $msg = D('ParkService')->queryOrderPriceD3($village_id,$car_number,$this->_uid,$spread,$channel_info['device_number']);
                        if ($msg['error']) {
                            fdump_api(['错误'.__LINE__,$msg, $car_number,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                            $this->returnCodeError($msg['msg']);
                        }
                        $data['query_order_no'] = $msg['query_order_no'];
                        if(empty($data['query_order_no'])){
                            fdump_api(['未获取到车辆出场信息'.__LINE__,$data,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                            $this->returnCodeError('未获取到车辆出场信息!');
                        }
                    } else{
                        foreach ($visitor_info as $v){
                            $where_log = [];
                            $where_log['channel_id']=$channel_info['device_number'];
                            $where_log['car_number']=$v['car_id'];
                            $where_log['park_type']=2;
                            $time_condition = " add_time >= " . (time() - 300) . ' AND  add_time <=' . (time() + 150) ;
                            $where_log['_string']=$time_condition;
                            $log_info = D('Park_plateresult_log')->where($where_log)->find();

                            fdump_api([$log_info,D('Park_plateresult_log')->_sql()],'park_pay_order_0411_2',1);
                           //  print_r(D('Park_plateresult_log')->_sql());exit;

                            if(!empty($log_info)){
                                $msg = D('ParkService')->queryOrderPriceD3($village_id,$v['car_id'],$this->_uid,$spread,$channel_info['device_number']);
                                if ($msg['error']) {
                                    fdump_api(['错误'.__LINE__,$msg, $v['car_id'],$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                                    $this->returnCodeError($msg['msg']);
                                }
                                fdump_api([$log_info,$msg],'park_pay_order_0411_2',1);
                                $data['query_order_no'] = $msg['query_order_no'];
                                break;
                            }else{
                                $where_log = [];
                                $where_log['channel_id']=$channel_info['device_number'];
                                $where_log['park_type']=2;
                                $log_info = D('Park_plateresult_log')->where($where_log)->order('id DESC')->find();
                                if(!empty($log_info)&&$log_info['car_number']==$v['car_id']){
                                    $msg = D('ParkService')->queryOrderPriceD3($village_id,$v['car_id'],$this->_uid,$spread,$channel_info['device_number']);
                                    if ($msg['error']) {
                                        fdump_api(['错误'.__LINE__,$msg, $v['car_id'],$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                                        $this->returnCodeError($msg['msg']);
                                    }
                                    $data['query_order_no'] = $msg['query_order_no'];
                                    break;
                                }
                            }
                        }
                        fdump_api([$data],'park_pay_order_0411_2',1);
                        if(empty($data['query_order_no'])){
                            fdump_api(['未获取到车辆出场信息'.__LINE__,$data,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                            $this->returnCodeError('未获取到车辆出场信息!');
                        }
                    }

                }
                $this->returnCode(0, $data);
            }else{
                if (!$car_number) {
                    fdump_api(['请填写车牌号'.__LINE__,$data,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                    $this->returnCodeError('请填写车牌号!');
                }
                $msg = D('ParkService')->queryOrderPriceD3($village_id,$car_number,$this->_uid,$spread );
                if ($msg['error']) {
                    fdump_api(['错误'.__LINE__,$msg,$car_number,$spread,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                    $this->returnCodeError($msg['msg']);
                }
                $data['query_order_no'] = $msg['query_order_no'];
                $this->returnCode(0, $data);
            }

        }
        elseif (!$car_number && 2==$spread) {
            $channel_id = I('channel_id','0', 'trim');
            if(!isset($_POST['channel_id'])){
                fdump_api(['通道号不能为空'.__LINE__,$channel_id,$car_number,$spread,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError('通道号不能为空!');
            }
            $park_system = M('Park_system')->where(array('park_id'=>$village_id))->find();
            if(empty($park_system)){
                fdump_api(['停车系统信息不存在,请联系停车场人员配置'.__LINE__,$park_system,$village_park_config,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError('停车系统信息不存在,请联系停车场人员配置!');
            }
            // 如果是直付  查询下用户是否存在无牌车在车场内
            $m_nolicence_in_park = M('Nolicence_in_park');
            $where_no = [
                'uid' => $this->_uid,
                'park_id' => $park_system['park_id'],
                'is_out_park' => 0,
                'is_in_park' => 1,
                'token' => $park_system['token']
            ];
            $nolicence_in_park = $m_nolicence_in_park->where($where_no)->order('id DESC')->find();
            fdump_api(['无牌车入场记录查询'.__LINE__,$nolicence_in_park,$_REQUEST],'park/'.$park_system['park_id'].'/park_pay_order_log',1);
            $licence = '';
            $car_number = '';
            $order_id = '';
            $pay_scene = 1;
            if ($nolicence_in_park) {
                $m_in_park = M('in_park');
                // 获取下最新的停车订单
                $car_number = $nolicence_in_park['car_number'];
                $where_in = [
                    'car_number' => $car_number,
                    'park_id' => $park_system['park_id'],
                    'is_out' => 0,
                    'is_paid' => 0,
                    'token' => $park_system['token']
                ];
                $in_park = $m_in_park->where($where_in)->find();
                $order_id = $in_park['order_id'] ? $in_park['order_id'] : '';
                if (!$in_park) {
                    $licence = $car_number;
                }
                $pay_scene = 2;
            }

            // 记录一个订单
            $data_temp['service_name'] = 'query_price';
            $data_temp['village_id'] = $village_id;
            $data_temp['add_time'] = time();
            $data_temp['state'] = 0;
            $data_temp['status'] = 0;
            $data_temp['is_pay_scene'] = $pay_scene;
            $data_temp['out_channel_id'] = strval($channel_id);
            try {
                $free_time = M('House_village_park_charge')->where(['village_id' =>$village_id])->getField('free_time');
                if ($free_time&&$free_time>0) {
                    $data_temp['free_out_time'] = $free_time;
                }
            } catch (\Exception $e) {
            }
            fdump_api(['临时订单'.__LINE__,$data_temp],'park/'.$park_system['park_id'].'/park_pay_order_log',1);
            $query_order_no = M('House_village_parking_temp')->data($data_temp)->add();
            $data['query_order_no'] = 'query_price_'.$query_order_no;


            $json_data['car_number'] = $car_number;
            $json_data['service_name'] = 'query_price';
            $json_data['order_id'] = $order_id;
            $json_data['park_id'] = strval($park_system['park_id']);
            $json_data['pay_scene'] = $pay_scene;
            $json_data['out_channel_id'] = strval($channel_id);
            $json_data['query_order_no'] = 'query_price_'.$query_order_no;
            $json_data['licence'] = $licence;
            $json_data['msg_id'] = $data['query_order_no'];


            $post_data['unserialize_desc'] = serialize($json_data);
            $post_data['park_id'] = $park_system['park_id'];
            $post_data['token'] = $park_system['token'];
            $post_data['service_name'] = 'query_price';
            $post_data['order_id'] = $order_id;
            $post_data['create_time'] = time();
            $post_data['village_id'] = $village_id;
            $post_data['car_number'] = $car_number;
            $post_data['msg_id'] = $data['query_order_no'];
            $post_data['pay_scene'] = $pay_scene;
            fdump_api(['下发命令记录'.__LINE__,$post_data],'park/'.$park_system['park_id'].'/park_pay_order_log',1);
            $res = M('Park_total_record')->data($post_data)->add();
            if($res){
                $this->returnCode(0, $data);
            }else{
                fdump_api(['查询失败'.__LINE__,M('Park_total_record')->getDbError(),$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError('查询失败!');
            }
        } else {
            if(empty(I('car_number'))){
                fdump_api(['车牌号不能为空'.__LINE__,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError('车牌号不能为空!');
            }

            $channel_id = I('channel_id','0', 'trim');
            if(!isset($_POST['channel_id'])){
                fdump_api(['通道号不能为空'.__LINE__,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError('通道号不能为空!');
            }
//            if(empty(I('channel_id'))){
//                $this->returnCodeError('通道号不能为空!');
//            }

            if ('D3'!=$village_park_config['park_sys_type']){
                $park_system = M('Park_system')->where(array('park_id'=>$village_id))->find();
                if(empty($park_system)){
                    fdump_api(['停车系统信息不存在,请联系停车场人员配置'.__LINE__,$park_system,$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                    $this->returnCodeError('停车系统信息不存在,请联系停车场人员配置!');
                }
            }

            $in_park = M('In_park')->where(array('car_number'=>trim(I('car_number')),'is_paid'=>0,'is_out'=>0))->order('id desc')->find();
            if(empty($in_park)){
                $in_park = M('In_park')->where(array('car_number'=>trim(I('car_number')),'is_paid'=>0))->order('id desc')->find();
                fdump_api(['车辆不在停车场'.__LINE__,$_REQUEST,$_SERVER,$in_park,$this->_uid,$village_park_config,$village_id],'park/userParkPayOrderLog',1);
//                $this->returnCodeError('您的车不在该停车场!');
            }

            $json_data['car_number'] = I('car_number');
            $json_data['order_id'] = $in_park['order_id']? $in_park['order_id']:'';
            if ('D3'!=$village_park_config['park_sys_type']) {
                $json_data['park_id'] = $park_system['park_id'];
            }else{
                $json_data['park_id'] =$village_id;
            }
            $pay_scene = 0;
            $json_data['pay_scene'] = $pay_scene;
            $json_data['out_channel_id'] = $channel_id;
            $json_data['query_order_no'] = '';
            $json_data['licence'] = '';
            $json_data['service_name'] = 'query_price';
            $json_data['msg_id'] = md5(uniqid(microtime(true),true));


            $post_data['unserialize_desc'] = serialize($json_data);
            if ('D3'!=$village_park_config['park_sys_type']) {
                $post_data['park_id'] = $park_system['park_id'];
                $post_data['token'] = $park_system['token'];
                $post_data['service_name'] = 'query_price';
            }else{
                $post_data['park_id'] =$village_id;
            }
            $post_data['park_id'] = $park_system['park_id'];
            $post_data['msg_id'] = $json_data['msg_id'];


            $post_data['order_id'] = $in_park['order_id']? $in_park['order_id']:'';
            $post_data['create_time'] = time();
            $post_data['village_id'] = $village_id;
            $post_data['car_number'] = $car_number;
            if (2==$spread && !empty(C('customization.a1_park_direct_payment'))){
                $pay_scene = 1;
            }
            $post_data['pay_scene'] = $pay_scene;
            fdump_api(['预付查询-直付出场，下发命令记录'.__LINE__,$post_data,$spread,$json_data],'park/'.$park_system['park_id'].'/park_pay_order_log',1);
            $res = M('Park_total_record')->data($post_data)->add();
            if($res){
                $park_log['car_number'] = I('car_number');
                $park_log['user_id'] = $this->_uid ? : 0;
                $park_log['add_time'] = time();
                M('Temp_park_log')->data($park_log)->add();
                $this->returnCode(0,$data);
            }else{
                fdump_api(['查询失败'.__LINE__,M('Park_total_record')->getDbError(),$this->_uid,$_REQUEST],'park/'.$village_id.'/errParkPayOrderLog',1);
                $this->returnCodeError('查询失败!');
            }
        }
    }


    /**
     * 轮训请求数据
     */
    public function upload_query_price()
    {
        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        // 如果车牌号为空  且 判断依据 spread=1 为预付   spread=2 为直付
        $car_number = I('car_number', '', 'trim');
        $query_order_no = I('query_order_no', '', 'trim');
        if(empty($car_number) && !$query_order_no){
            $this->returnCodeError('车牌号不能为空!');
        }

        $house_village = D('House_village')->where(array('village_id'=>$village_id))->find();
        $arr = [];
        $where_temp = [];
        $where_temp['is_out_park'] = 0;
        $where_temp['status'] = 0;

        $village_park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
        if (2==$village_park_config['park_versions'] && 'D3'==$village_park_config['park_sys_type']){
            if ($car_number) {
                $where_temp['car_number'] = $car_number;
            }
            if(!empty($query_order_no)){
                $where_temp['id'] = $query_order_no;
            }
            $parking_temp = M('House_village_parking_temp')->where($where_temp)->order('id desc')->find();
            if($parking_temp){
                $arr['in_time'] = $parking_temp['in_time'] ? date('Y-m-d H:i:s',$parking_temp['in_time']) : '';

                $duration = $parking_temp['duration'] ? $parking_temp['duration'] : 0;
//            $duration = 1666;
                $hour = 0;
                $day = 0;
                if ($duration>=1440) {
                    $day = intval($duration/1440);
                    $duration = $duration - $day*1440;
                }
                if ($duration>60) {
                    $hour = intval($duration/60);
                    $duration = $duration - $hour*60;
                }
                $minute = $duration;
                $duration_msg = '';
                if ($day) {
                    $duration_msg .=$day.'天 ';
                }
                if ($hour) {
                    $duration_msg .=$hour.'小时';
                }
                if ($minute) {
                    $duration_msg .=$minute.'分钟';
                }

                $arr['duration_num'] = $parking_temp['duration'] ? $parking_temp['duration'] : 0;
                $arr['duration'] = $duration_msg;
                $arr['free_out_time'] = $parking_temp['free_out_time']? $parking_temp['free_out_time']:0;
                $arr['free_out_time_desc'] = $parking_temp['free_out_time']? $parking_temp['free_out_time']:0;
                $arr['price'] = floatval($parking_temp['price'])>0 ? $parking_temp['price']:0;
                $arr['village_name'] = $house_village['village_name']?$house_village['village_name']:'';
            }else{
                $arr['in_time'] ='';
                $arr['duration'] ='';
                $arr['free_out_time'] ='';
                $arr['free_out_time_desc'] = '';
                $arr['price'] ='';
                $arr['village_name'] = '';
            }
            $arr['car_number'] = $parking_temp['car_number'];
        }else{
            if (2!=$village_park_config['park_versions'] || 'D1'!=$village_park_config['park_sys_type']) {
                $park_system = M('Park_system')->where(array('park_id'=>$village_id))->find();
                $where_temp['token'] = $park_system['token'];
            }
            if ($car_number) {
                $where_temp['car_number'] = $car_number;
            }
            if(strpos($query_order_no,'query_price_') !== false){
                $query_order_no = str_replace('query_price_','',$query_order_no);
                $where_temp['id'] = $query_order_no;
            }
            $parking_temp = M('House_village_parking_temp')->where($where_temp)->order('id desc')->find();
            if($parking_temp){
                $arr['in_time'] = $parking_temp['in_time'] ? date('Y-m-d H:i:s',$parking_temp['in_time']) : '';

                $duration = $parking_temp['duration'] ? $parking_temp['duration'] : 0;
//            $duration = 1666;
                $hour = 0;
                $day = 0;
                if ($duration>=1440) {
                    $day = intval($duration/1440);
                    $duration = $duration - $day*1440;
                }
                if ($duration>60) {
                    $hour = intval($duration/60);
                    $duration = $duration - $hour*60;
                }
                $minute = $duration;
                $duration_msg = '';
                if ($day) {
                    $duration_msg .=$day.'天 ';
                }
                if ($hour) {
                    $duration_msg .=$hour.'小时';
                }
                if ($minute) {
                    $duration_msg .=$minute.'分钟';
                }

                $arr['duration_num'] = $parking_temp['duration'] ? $parking_temp['duration'] : 0;
                $arr['duration'] = $duration_msg;
                $arr['free_out_time'] = $parking_temp['free_out_time']? $parking_temp['free_out_time']:0;
                $arr['free_out_time_desc'] = $parking_temp['free_out_time']? $parking_temp['free_out_time']:0;
                $arr['price'] = floatval($parking_temp['price'])>0 ? $parking_temp['price']:0;
                $arr['village_name'] = $house_village['village_name']?$house_village['village_name']:'';
            }else{
                $arr['in_time'] ='';
                $arr['duration'] ='';
                $arr['free_out_time'] ='';
                $arr['free_out_time_desc'] = '';
                $arr['price'] ='';
                $arr['village_name'] = '';
            }
            $arr['car_number'] = $parking_temp['car_number'];
        }

        $this->returnCode(0, $arr);

    }


    public function park_go_pay_old()
    {
        fdump($_POST, 'park_go_pay', true);


        $pay_type = I('type','park');
        $village_id = I('village_id', '');

        $pay_name = $this->pay_list_type[$pay_type];
        if(empty($pay_name)){
            fdump_api(['msg' => '去支付-当前访问的缴费类型不存在','$_POST' => $_POST,'$_GET' => $_GET],"park/{$village_id}/err_park_go_pay_old",1);
            $this->returnCodeError('当前访问的缴费类型不存在');
        }
        $pigcms_id = I('pigcms_id', '');
//        if (empty($pigcms_id)) {
//            $this->returnCode('20120004');
//        }
        $car_type = I('car_type','','trim');
        if(empty($car_type)){//车类型 month_type  stored_type temporary_type
            fdump_api(['msg' => '去支付-车类型不能为空','$_POST' => $_POST,'$_GET' => $_GET],"park/{$village_id}/err_park_go_pay_old",1);
            $this->returnCodeError('车类型不能为空!');
        }

        if($car_type == 'month_type'){
            if(empty(I('month_end_time'))){
                fdump_api(['msg' => '去支付-到期时间不能为空','$_POST' => $_POST,'$_GET' => $_GET],"park/{$village_id}/err_park_go_pay_old",1);
                $this->returnCodeError('到期时间不能为空!');
            }
        }
//        if(empty(I('car_id'))){//车辆id
//            $this->returnCodeError('车辆id不能为空!');
//        }
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);
        if ($car_type != 'temporary_type') {
            $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息
        }

        //家属 获取业主的欠费信息
//        if ($now_user_info['parent_id']) {
//            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
//        }
        if (!isset($_POST['money'])) {
            fdump_api(['msg' => '去支付-缺少金额','$_POST' => $_POST,'$_GET' => $_GET],"park/{$village_id}/err_park_go_pay_old",1);
            $this->returnCode('20120048');
        }
        if(I('car_type') == 'month_type'){
            $data_order['month_end_time'] = I('month_end_time')?strtotime(I('month_end_time').' 23:59:59'):'';//如果为月租车则记录到期时间
        }

        $car_id = I('car_id','', 'trim');
        if (!empty($car_id)) {
            $parking_car_single = D('House_village_parking_car')->where(array('car_id'=>$car_id))->find();
            if (empty($parking_car_single)) {
                fdump_api(['msg' => '去支付-对应车辆不存在','$_POST' => $_POST,'$_GET' => $_GET,'$car_id' => $car_id],"park/{$village_id}/err_park_go_pay_old",1);
                $this->returnCodeError('对应车辆不存在!');
            }
            $data_order['car_number'] = $parking_car_single['province'].$parking_car_single['car_number'];
            if(I('car_type') == 'month_type'){
                // 如果是月租车  传值结束时间小于等于当前时间进行拦截
                if ($parking_car_single['end_time'] && intval($parking_car_single['end_time'])>=strtotime(I('month_end_time'))) {
                    fdump_api(['msg' => '去支付-月租车到期时间必须大于当前到期时间','$_POST' => $_POST,'$_GET' => $_GET,'$parking_car_single' => $parking_car_single],"park/{$village_id}/err_park_go_pay_old",1);
                    $this->returnCodeError('月租车到期时间必须大于当前到期时间!');
                }
            }
        }

        $data_order['money'] = I('money') + 0;
        $data_order['order_name'] = '社区缴费：' . $pay_name;
        $data_order['uid'] = $this->_uid ? : 0;
        $data_order['bind_id'] = ($now_user_info&&$now_user_info['pigcms_id'])?$now_user_info['pigcms_id']:'';
        $data_order['village_id'] = $now_village['village_id'];
        $data_order['time'] = $_SERVER['REQUEST_TIME'];
        $data_order['paid'] = 0;
        $data_order['order_type'] = $pay_type;
        $data_order['car_type'] = I('car_type');
        $data_order['car_id'] = $car_id;
        if(I('car_type') == 'temporary_type'){
            $car_number = I('car_number', '', 'trim');
            if(empty($car_number)){
                fdump_api(['msg' => '去支付-车牌号不能为空','$_POST' => $_POST,'$_GET' => $_GET,'$data_order' => $data_order],"park/{$village_id}/err_park_go_pay_old",1);
                $this->returnCodeError('车牌号不能为空!');
            }
            $data_order['car_number'] = $car_number;//如果是临时车,则需要传
			$data_order['order_name'].= '（ ' . $car_number . ' ）';
			// 如果是d1查询当前记录订单金额
            $village_park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
            if (2==$village_park_config['park_versions'] && 'D1'==$village_park_config['park_sys_type']) {

                $whereTemp = [
                    'service_name' => 'd1_query_price',
                    'car_number' => $car_number,
                    'comid' => trim($village_park_config['comid']),
                    'is_paid' => 0,
                ];
                $temp = M('House_village_parking_temp')->where($whereTemp)->field('id,order_id, price')->order('id DESC')->find();
                if ($temp) {
                    if ($temp['price'] && $temp['price']!=$data_order['money']) {
                        $data_order['money'] = $temp['price'];
                    }
                    if ($temp['order_id']) {
                        $data_order['third_id'] = $temp['order_id'];
                    }
                } else {
                    fdump_api(['msg' => '去支付-未查到对应待支付订单','$_POST' => $_POST,'$_GET' => $_GET,'$data_order' => $data_order,'$whereTemp' => $whereTemp],"park/{$village_id}/err_park_go_pay_old",1);
                    $this->returnCodeError('未查到对应待支付订单!');
                }
            }
            elseif(2==$village_park_config['park_versions'] && 'D3'==$village_park_config['park_sys_type']){
                $whereTemp = [
                    'park_sys_type' => 'D3',
                    'car_number' => $car_number,
                    'village_id' => $village_id,
                    'is_paid' => 0,
                ];
                $temp = M('House_village_parking_temp')->where($whereTemp)->field('id,order_id, price')->order('id DESC')->find();
                if ($temp) {
                    if ($temp['price'] && $temp['price']!=$data_order['money']) {
                        $data_order['money'] = $temp['price'];
                    }
                    if ($temp['order_id']) {
                        $data_order['third_id'] = $temp['order_id'];
                    }
                } else {
                    fdump_api(['msg' => '去支付-未查到对应待支付订单','$_POST' => $_POST,'$_GET' => $_GET,'$data_order' => $data_order,'$whereTemp' => $whereTemp],"park/{$village_id}/err_park_go_pay_old",1);
                    $this->returnCodeError('未查到对应待支付订单!');
                }
            }
            elseif(2==$village_park_config['park_versions'] && 'A1'==$village_park_config['park_sys_type']){
                $whereTemp = [
                    'park_sys_type' => 'A1',
                    'service_name' => 'query_price',
                    'car_number' => $car_number,
                    'village_id' => $village_id,
                    'is_paid' => 0,
                ];
                $temp = M('House_village_parking_temp')->where($whereTemp)->field('id,order_id, price')->order('id DESC')->find();
                if ($temp) {
                    if ($temp['price'] && $temp['price']!=$data_order['money']) {
                        $data_order['money'] = $temp['price'];
                    }
                    if ($temp['order_id']) {
                        $data_order['third_id'] = $temp['order_id'];
                    }
                } else {
                    fdump_api(['msg' => '去支付-未查到对应待支付订单','$_POST' => $_POST,'$_GET' => $_GET,'$data_order' => $data_order,'$whereTemp' => $whereTemp],"park/{$village_id}/err_park_go_pay_old",1);
                    $this->returnCodeError('未查到对应待支付订单!');
                }
            }
        }

		//临时车停车可以不用登录
		if($this->_uid){
			$userinfo =  D('User')->get_user($this->_uid);
			$property_info = D('House_village_pay_order')->get_score($data_order,$userinfo);
			$data_order['score_can_use'] = $property_info['use_total_score_count'];
			$data_order['score_can_pay'] = $property_info['use_total_money'];
			$data_order['score_percent'] = $property_info['score_percent'];
			$data_order['score_can_get'] = $property_info['generate_integral'];
			$data_order['property_month_num'] = isset($_POST['park_month_num'])?$_POST['park_month_num']:0;
			$data_order['presented_property_month_num'] = isset($_POST['presented_park_month_num'])?$_POST['presented_park_month_num']:0;
			$score_data['score'] = $property_info['use_total_score_count'];
			$score_data['desc'] = "缴纳".$data_order['order_name']." ".$_POST['money'].C('config.Currency_txt')." 支出积分";
			$score_data['generate_integral'] = $property_info['generate_integral'];
			$score_data['generate_integral_desc'] = "缴纳【".$data_order['order_name']."】".$_POST['money'].C('config.Currency_txt')." 增加积分";
		}
        if($order_id = D('House_village_pay_order')->data($data_order)->add()){
            if (!empty($car_number)&&!empty($village_id)){
                $whereIn = array('car_number'=>$car_number,'village_id'=>$village_id,'is_paid'=>0,'is_out'=>0);
                if ($temp && isset($temp['order_id'])&&trim($temp['order_id'])) {
                    $whereIn['order_id'] = trim($temp['order_id']);
                }
                $inParkMsg = D('In_park')->where($whereIn)->find();
                fdump_api(['msg' => '去支付-入场信息','$_POST' => $_POST,'$data_order' => $data_order,'$inParkMsg' => $inParkMsg],"park/{$village_id}/park_go_pay_old_log",1);
                D('In_park')->where($whereIn)->data(array('pay_order_id' => $order_id))->save();
            }
            //添加到订单，直接支付
            $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $pay_order_param = array(
                'business_type' => 'house_village_pay',
                'business_id' => $now_order['order_id'],
                'order_name' => $now_order['order_name'],
                'uid' => $now_order['uid'],
                'total_money' => $now_order['money'],
                'wx_cheap' => 0,
            );
            if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                $pay_order_param['is_own'] = 5;
            } else {
                $pay_order_param['is_own'] = 4;

            }

            $plat_order_result = D('Plat_order')->add_order($pay_order_param);


            if ($plat_order_result['error_code']) {
                $this->returnCodeError($plat_order_result['error_msg']);
            }
            $base_url = D('House_village')->base_url;
            $arr['type'] = 'plat';
            $arr['order_id'] = $plat_order_result['order_id'];
            $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/shop_new/confirmOrder/pay?order_id=' . $plat_order_result['order_id'] . '&type=plat&order_from=1';
            $this->returnCode(0, $arr);

        } else {
            fdump_api(['msg' => '去支付-保存订单失败','$_POST' => $_POST,'$_GET' => $_GET,'$data_order' => $data_order],"park/{$village_id}/err_park_go_pay_old",1);
            $this->returnCode('40000002');
        }
    }

    public function park_go_pay()
    {
        fdump($_POST, 'park_go_pay', true);


        $pay_type = I('type','park');

        $pay_name = $this->pay_list_type[$pay_type];
        if(empty($pay_name)){
            $this->returnCodeError('当前访问的缴费类型不存在');
        }
        $pigcms_id = I('pigcms_id', '');
//        if (empty($pigcms_id)) {
//            $this->returnCode('20120004');
//        }
        $car_type = I('car_type','','trim');
        if(empty($car_type)){//车类型 month_type  stored_type temporary_type
            $this->returnCodeError('车类型不能为空!');
        }

        if($car_type == 'month_type'){
            if(empty(I('month_end_time'))){
                $this->returnCodeError('到期时间不能为空!');
            }
        }
//        if(empty(I('car_id'))){//车辆id
//            $this->returnCodeError('车辆id不能为空!');
//        }
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $now_village = $this->get_village($village_id);
        if ($car_type != 'temporary_type') {
            $now_user_info = $this->get_user_village_info($pigcms_id, $village_id, $this->_uid);//==>郭先森==>获取当前社区我的信息
        }
        $new_charge_time=D('House_new_charge_time')->where(array('property_id'=>$now_village['property_id']))->find();
        $is_new_effect_time=false;
        if (!empty($new_charge_time) && isset($new_charge_time['take_effect_time']) && $new_charge_time['take_effect_time']){
            $take_effect_time=$new_charge_time['take_effect_time'];
            $nowtime=time();
            if ($nowtime>$take_effect_time) {
                // 设置了生效时间 并且 当前时间大于生效时间 返回true 其他返回false
                $is_new_effect_time= true;
            }
        }
        if(!$is_new_effect_time){
            $this->park_go_pay_old();
            exit();
        }
        //家属 获取业主的欠费信息
//        if ($now_user_info['parent_id']) {
//            $now_user_info = $this->get_user_village_info($now_user_info['parent_id'], $village_id, $this->_uid);
//        }
        if ((!isset($_POST['money'])||$_POST['money']<=0)&&$car_type != 'temporary_type') {
            $this->returnCodeError('支付金额需大于0!');
        }
        if ((!isset($_POST['money'])||$_POST['money']<=0)&&$car_type == 'temporary_type') {
            $this->returnCodeError('当前停车未产生费用无需支付!');
        }
        if(I('car_type') == 'month_type'){
            $data_order['month_end_time'] = I('month_end_time')?strtotime(I('month_end_time')):'';//如果为月租车则记录到期时间
        }

        $car_id = I('car_id','', 'trim');
        $bind_car=[];
        $parking_car_single=[];
        if (!empty($car_id)) {
            $parking_car_single = D('House_village_parking_car')->where(array('car_id'=>$car_id))->find();
            if (empty($parking_car_single)) {
                $this->returnCodeError('对应车辆不存在!');
            }
            if(I('car_type') == 'month_type'){
                // 如果是月租车  传值结束时间小于等于当前时间进行拦截
                if ($parking_car_single['end_time'] && intval($parking_car_single['end_time'])>=strtotime(I('month_end_time'))) {
                    $this->returnCodeError('月租车到期时间必须大于当前到期时间!');
                }
            }
            $bind_car = D('House_village_bind_car')->where(array('car_id'=>$car_id))->find();
        }

        $data_order['money'] = I('money') + 0;
        $data_order['order_name'] = '社区缴费：' . $pay_name;
        $data_order['uid'] = $this->_uid ? : 0;
        $data_order['bind_id'] = ($now_user_info&&$now_user_info['pigcms_id'])?$now_user_info['pigcms_id']:'';
        $data_order['village_id'] = $now_village['village_id'];
        $data_order['time'] = $_SERVER['REQUEST_TIME'];
        $data_order['paid'] = 0;
        $data_order['order_type'] = $pay_type;
        $data_order['car_type'] = I('car_type');
        $data_order['car_id'] = $car_id;

        $postData['order_type'] = 'park_new';
        $postData['order_name'] = '新版停车费';
        $postData['village_id'] = $village_id;
        $postData['is_paid'] = 2;
        $postData['is_prepare'] = 2;
        $postData['pay_bind_id'] = $data_order['bind_id'];
        $postData['pigcms_id'] = ($bind_car&&$bind_car['user_id'])?$bind_car['user_id']:'0';
        $postData['position_id'] = ($parking_car_single&&$parking_car_single['car_position_id'])?$parking_car_single['car_position_id']:'0';
        $postData['stored_balance'] = ($parking_car_single&&$parking_car_single['stored_balance'])?$parking_car_single['stored_balance']:'0';
        $postData['property_id'] = $now_village['property_id'];
        $postData['order_no'] = '';
        $postData['add_time'] = time();
        $postData['from'] = 0;
        if(I('car_type') == 'temporary_type'){
            $car_number = I('car_number', '', 'trim');
            if(empty($car_number)){
                $this->returnCodeError('车牌号不能为空!');
            }
            $data_order['car_number'] = $car_number;//如果是临时车,则需要传
            $data_order['order_name'].= '（ ' . $car_number . ' ）';
            // 如果是d1查询当前记录订单金额
            $village_park_config = M('House_village_park_config')->where(array('village_id'=>$village_id))->find();
            if (2==$village_park_config['park_versions'] && 'D1'==$village_park_config['park_sys_type']) {

                $whereTemp = [
                    'service_name' => 'd1_query_price',
                    'car_number' => $car_number,
                    'comid' => trim($village_park_config['comid']),
                    'is_paid' => 0,
                ];
                $temp = M('House_village_parking_temp')->where($whereTemp)->field('id,order_id, price')->order('id DESC')->find();
                if ($temp) {
                    if ($temp['price'] && $temp['price']!=$data_order['money']) {
                        $data_order['money'] = $temp['price'];
                    }
                    if ($temp['order_id']) {
                        $data_order['third_id'] = $temp['order_id'];
                    }
                } else {
                    $this->returnCodeError('未查到对应待支付订单!');
                }
            }
            elseif(2==$village_park_config['park_versions'] && 'D3'==$village_park_config['park_sys_type']){
                $whereTemp = [
                    'park_sys_type' => 'D3',
                    'car_number' => $car_number,
                    'village_id' => $village_id,
                    'is_paid' => 0,
                ];
                $temp = M('House_village_parking_temp')->where($whereTemp)->field('id,order_id, price')->order('id DESC')->find();
                if ($temp) {
                    if ($temp['price'] && $temp['price']!=$data_order['money']) {
                        $data_order['money'] = $temp['price'];
                    }
                    if ($temp['order_id']) {
                        $data_order['third_id'] = $temp['order_id'];
                    }
                    $info=D('House_village_car_access_record')->getTempRuleId($village_id);
                    $postData['rule_id'] = $info['id'];
                    $postData['project_id'] = $info['charge_project_id'];
                } else {
                    $this->returnCodeError('未查到对应待支付订单!');
                }
            }
        }
        elseif(I('car_type') == 'month_type'){
            $rule_info = M('house_new_charge_rule')->where(array('id'=>I('rule_id')))->field('*')->find();
            $data_order['money']=$rule_info['unit_price'];
            $postData['rule_id'] = $rule_info['id'];
            $postData['project_id'] = $rule_info['charge_project_id'];
            $postData['position_id'] = I('position_id');
            $standard_info = M('House_new_charge_standard_bind')->where(array('rule_id'=>I('rule_id'),'position_id'=>I('position_id')))->field('*')->find();
            $postData['service_month_num'] =$standard_info['cycle']?$standard_info['cycle']:1 ;
            $postData['service_start_time'] = strtotime(date('Y-m-d 00:00:00'));
            $cycle = $standard_info['cycle'];
            if($rule_info['bill_create_set'] == 1){
                $postData['service_end_time'] = $postData['service_start_time']+86400*$cycle-1;
            }elseif ($rule_info['bill_create_set'] == 2){
                //todo 判断是不是按照自然月来生成订单
                if(C('config.open_natural_month') == 1){
                    $postData['service_end_time'] = strtotime("+$cycle month",$postData['service_start_time'])-1;
                }else{
                    $cycle = $cycle*30;
                    $postData['service_end_time'] = strtotime("+$cycle day",$postData['service_start_time'])-1;
                }
            }else{
                $postData['service_end_time'] = strtotime("+$cycle year",$postData['service_start_time'])-1;
            }
            fdump_api([I('car_type'),$postData],'go_pay_0507',1);
            $bind_info = M('House_village_bind_car')->where(array('car_id'=>$car_id))->field('*')->find();
            if(!empty($bind_info)){
                $user_info = M('house_village_user_bind')->where(array('pigcms_id'=>$bind_info['user_id']))->field('*')->find();
                if (!empty($user_info)){
                    $postData['pigcms_id'] = $user_info['pigcms_id']?$user_info['pigcms_id']:0;
                    $postData['name'] = $user_info['name']?$user_info['name']:'';
                    $postData['phone'] = $user_info['phone']?$user_info['phone']:'';
                }
            }

        }

        //临时车停车可以不用登录
        if($this->_uid){
            $postData['uid']=$this->_uid;
            $userinfo =  D('User')->get_user($this->_uid);

            $postData['pay_bind_name'] = $userinfo['name']?$userinfo['name']:'';
            $postData['pay_bind_phone'] = $userinfo['phone']?$userinfo['phone']:'';
        }
        $postData['total_money'] = $data_order['money'];
        $postData['modify_money'] = $data_order['money'];
        $postData['unit_price'] = $data_order['money'];
        $postData['car_type'] = I('car_type');
        $postData['car_number'] = (!$car_number&&$parking_car_single)?$parking_car_single['province'].$parking_car_single['car_number']:$car_number;
        $postData['car_id'] = $car_id;
        fdump_api([$postData],'go_pay_0507',1);
        $order_id= D('House_new_pay_order')->data($postData)->add();
        fdump_api([$order_id,$postData],'go_pay_0507',1);
        if($order_id){
            $summaryData['uid'] = isset($postData['uid'])?$postData['uid']:0;
            $summaryData['pay_uid'] = isset($postData['uid'])?$postData['uid']:0;
            $summaryData['order_no'] =  build_real_orderid($summaryData['uid']);
            $summaryData['total_money'] = $data_order['money'];
            $summaryData['is_paid'] = 2;
            $summaryData['pay_type'] = 4;
            $summaryData['is_online'] = 1;
            $summaryData['village_id'] = $village_id;
            $summaryData['pay_bind_id'] = $data_order['bind_id'];
            $summaryData['pigcms_id'] = $postData['pigcms_id'];
            $summaryData['position_id'] = $postData['position_id'];

            $summaryData['property_id'] = $now_village['property_id'];
            if (I('car_type') == 'month_type'){
                $summaryData['position_id'] = I('position_id');
                $summaryData['pigcms_id'] = $user_info['pigcms_id']?$user_info['pigcms_id']:0;
                $summaryData['name'] = $user_info['name']?$user_info['name']:'';
                $summaryData['phone'] = $user_info['phone']?$user_info['phone']:'';
            }
            $summary_order_id = D('House_new_pay_order_summary')->data($summaryData)->add();
            fdump_api([$summary_order_id,$summaryData],'go_pay_0507',1);
            if ($summary_order_id){
                D('House_new_pay_order')->where(array('order_id' => $order_id))->data(['summary_id'=>$summary_order_id,'pay_type'=>4])->save();
            }
            if (!empty($car_number)&&!empty($village_id)){
                D('In_park')->where(array('car_number'=>$car_number,'village_id'=>$village_id,'is_paid'=>0,'is_out'=>0))->data(array('pay_order_id' => $summary_order_id))->save();
            }
            //添加到订单，直接支付
           // $now_order = D('House_village_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $now_order = D('House_new_pay_order')->field(true)->where(array('order_id' => $order_id))->find();
            $pay_order_param = array(
                'business_type' => 'village_new_pay',
                'business_id' => $summary_order_id,
                'order_name' => $now_order['order_name'],
                'uid' => $now_order['uid'],
                'total_money' => $data_order['money'],
                'wx_cheap' => 0,
            );
            if ($this->config['open_village_sub_mchid'] && $now_village['sub_mch_id']) {
                $pay_order_param['is_own'] = 5;
            } else {
                $pay_order_param['is_own'] = 4;

            }
            $plat_order_result = D('Plat_order')->add_order($pay_order_param);
            fdump_api([$plat_order_result,$pay_order_param],'go_pay_0507',1);
            if ($plat_order_result['error_code']) {
                $this->returnCodeError($plat_order_result['error_msg']);
            }
            $base_url = D('House_village')->base_url;
            $arr['type'] = 'village_new_pay';
            $arr['order_id'] = $plat_order_result['order_id'];
            $arr['order_url'] = $this->config['site_url'] . $base_url . 'pages/pay/check?order_id=' . $plat_order_result['order_id'] . '&order_type=village_new_pay';
            fdump_api([$plat_order_result,$pay_order_param],'go_pay_0507',1);
            $this->returnCode(0, $arr);

        } else {
            $this->returnCode('40000002');
        }
    }


    public function get_adver_info()
    {
        $village_id = I('village_id', '');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $arr = [];
        $adver_village = M('Adver_village')->where(array('village_id'=>$village_id,'status'=>1))->select();
        if(empty($adver_village)){
            $arr['url'] = '';
            $arr['android_pic'] = '';
        }
        $adver_arr = [];
        foreach($adver_village as $v){
            $adver_arr[] = $v['adver_id'];
        }
        $adver_where['id'] = array('in',$adver_arr);
        $adver_where['intelligent_hardware_type'] = 3;
        $adver_where['advert_type'] = 0;
        $adver_where['status'] = 1;
        $door_adver = M('House_open_door_adver')->where($adver_where)->order('id desc')->find();
        if(empty($door_adver)){
            $arr['url'] = '';
            $arr['android_pic'] = '';
        }else{
            $arr['url'] = $door_adver['url'];
            $arr['android_pic'] = file_domain().$door_adver['android_pic'];

        }

        $this->returnCode(0, $arr);
    }


    /**
     * 无牌车入场
     */
    public function nolicence_in_park()
    {
        if (empty($this->_uid)) {
            //临时用户特殊处理
            if(empty($_POST['tmp_ticket'])){
                $this->returnCode('20000009');
            }
            $info = ticket::get($_POST['tmp_ticket'], $this->DEVICE_ID, true);
            if ($info) {
                $this->_uid = 900000000 + $info['uid'];
            }
            if (empty($this->_uid)) {
                $this->returnCode('20000009');
            }
        }

        $village_id = I('village_id');
        if (empty($village_id)) {
            $this->returnCode('30000001');
        }
        $channel_id = I('channel_id','0');
        if(!isset($_POST['channel_id'])){
            $this->returnCodeError('通道id不存在!');
        }
        $where_passage = [];
        $where_passage['channel_number'] = $channel_id;
        $where_passage['village_id'] = $village_id;
        $res = M('Park_passage')->where($where_passage)->find();
        if(empty($res)){
            $this->returnCodeError('通道异常!');
        }
        $park_system = M('Park_system')->where(array('park_id'=>$village_id))->find();
        if(empty($park_system)){
            $this->returnCodeError('该停车配置有误');
        }
        // 随机八位数 数字和大写字母组合
        $car_number = '临'.createRandomStr(7,false,false,true);
        $where_replace = [
            'car_number' => $car_number,
            'is_out_park' => 0,
            'village_id' => $village_id,
        ];
        $replace_car = M('nolicence_in_park')->where($where_replace)->find();
        while($replace_car)
        {
            // 去除和在停车存在重复问题
            $car_number = '临'.createRandomStr(7,false,false,true);
            $where_replace['car_number'] = $car_number;
            $replace_car = M('nolicence_in_park')->where($where_replace)->find();
        }

        $data['uid'] = $this->_uid;
        $data['car_number'] = $car_number;
        $data['is_out_park'] = 0;
        $data['token'] = $park_system['token'];
        $data['village_id'] = $village_id;
        $data['park_id'] = $park_system['park_id'];
        $data['channel_id'] = $channel_id;
        $data['is_in_park'] = 0;
        $add = M('Nolicence_in_park')->data($data)->add();
        if($add){
            $json_data['service_name'] = 'nolicence_in_park';
            $json_data['car_number'] = $car_number;//车牌
            $json_data['park_id'] = $park_system['park_id'];
            $json_data['channel_id'] = $channel_id;
            $json_data['timetemp'] = time();

            $post_data['unserialize_desc'] = serialize($json_data);
            $post_data['park_id'] = $park_system['park_id'];
            $post_data['token'] = $park_system['token'];
            $post_data['service_name'] = 'nolicence_in_park';
            $post_data['create_time'] = time();
            $post_data['village_id'] = $village_id;
            $post_data['car_number'] = $car_number;

            $park_total_record = M('Park_total_record')->data($post_data)->add();//无牌车
            if($park_total_record){
                // 将现存的自身无牌车出场
                $where_no = [
                    'uid' => $this->_uid,
                    'park_id' => $park_system['park_id'],
                    'token' =>  $park_system['token'],
                    'is_out_park' => 0,
                    'id' => array('neq', $add)
                ];
                $save_no = [
                    'is_out_park' => 1
                ];
                M('Nolicence_in_park')->where($where_no)->data($save_no)->save();
                $ret = [];
                $ret['errorCode'] = 0;
                $ret['errorMsg'] = '';
                $ret['car_number'] = $car_number;
                $ret['village_id'] = $village_id;
                $ret['channel_id'] = $channel_id;
                $this->returnCode(0, $ret);
            }else{
                $this->returnCodeError('入场信息错误,请联系工作人员处理入场');
            }

        }else{
            $this->returnCodeError('入场信息错误,请联系工作人员处理入场');
        }
    }

    /**
     * 计算出两个日期之间的月份
     * @author Eric
     * @param  [type] $start_date [开始日期，如2014-03]
     * @param  [type] $end_date   [结束日期，如2015-12]
     * @param  string $explode    [年份和月份之间分隔符，此例为 - ]
     * @param  boolean $addOne    [算取完之后最后是否加一月，用于算取时间戳用]
     * @return [type]             [返回是两个月份之间所有月份字符串]
     */
    public function dateMonths($start_date,$end_date,$explode='-',$addOne=false){
        //判断两个时间是不是需要调换顺序
        $start_int = strtotime($start_date);
        $end_int = strtotime($end_date);
        if($start_int > $end_int){
            $tmp = $start_date;
            $start_date = $end_date;
            $end_date = $tmp;
        }


        //结束时间月份+1，如果是13则为新年的一月份
        $start_arr = explode($explode,$start_date);
        $start_year = intval($start_arr[0]);
        $start_month = intval($start_arr[1]);


        $end_arr = explode($explode,$end_date);
        $end_year = intval($end_arr[0]);
        $end_month = intval($end_arr[1]);


        $data = array();
        $data[] = strtotime($start_date);


        $tmp_month = $start_month;
        $tmp_year = $start_year;


        //如果起止不相等，一直循环
        while (!(($tmp_month == $end_month) && ($tmp_year == $end_year))) {
            $tmp_month ++;
            //超过十二月份，到新年的一月份
            if($tmp_month > 12){
                $tmp_month = 1;
                $tmp_year++;
            }
            $data[] = strtotime($tmp_year.$explode.str_pad($tmp_month,2,'0',STR_PAD_LEFT));
        }


        if($addOne == true){
            $tmp_month ++;
            //超过十二月份，到新年的一月份
            if($tmp_month > 12){
                $tmp_month = 1;
                $tmp_year++;
            }
            $data[] = $tmp_year.$explode.str_pad($tmp_month,2,'0',STR_PAD_LEFT);
        }


        return $data;
    }

    /**
     * 计算物业费
     * @author lijie
     * @date_time 2020/07/20 15:48
     * @param $dateMonths
     * @param $chargingStandard
     * @param $housesize
     * @return float|int
     */
    public function property_price($dateMonths,$chargingStandard,$housesize)
    {
        $property_price = 0;
        foreach ($dateMonths as $value){
            foreach ($chargingStandard as $v){
                if($value >= strtotime($v['date_month'])){
                    $price = $v['price'];
                }
            }
            if(isset($price)){
                $property_price += $price*$housesize;
            }
            unset($price);
        }
        return $property_price;
    }

    /**
     * 获取预缴物业费的费用
     * @author lijie
     * @date_time 2020/07/27
     * @param $chargingStandard
     * @param $housesize
     * @param $month
     * @param $num
     * @return float|int
     */
    public function get_all_fee($chargingStandard,$housesize,$month,$num)
    {
        foreach ($chargingStandard as $value){
            if(strtotime($value['date_month']) <= $month){
                $price = $value['price'];
            }
        }
        $property_price = $price*$housesize*$num;
        return $property_price;
    }

    /**
     * 获取当月物业费收费标准
     * @author lijie
     * @date_time 2020/07/30
     * @param $chargingStandard
     * @param $month
     * @return mixed
     */
    public function get_now_property_fee($chargingStandard,$month)
    {
        foreach ($chargingStandard as $value) {
            if (strtotime($value['date_month']) <= $month) {
                $price = $value['price'];
            }
        }
        return isset($price) ? $price : 0;
    }

    /**
     *根据小区id获取小区是否开启电子发票功能
     * @author lijie
     * @date_time 2020 / 07 / 06
     * @param $village
     * @param $field
     * @return mixed
     */
    public function is_open_e($village, $field)
    {
        $e_config = D('House_e_config');
        $where['village_id'] = $village;
        $res = $e_config->getConfig($where, $field);
        return $res;
    }


    /**物料领取者确认*/
    public function checkout_list() {
        $receive_id = I('receive_id');
        if (empty($receive_id)) {
            $this->returnCodeError('请使用正确工作人员身份进入');
        }
        $where = array(
            'mc.receive_type' => 0,
            'mc.receive_id' => $receive_id,
        );
        $d_materiel_checkout = M('Materiel_checkout');
        $count = $d_materiel_checkout->join('as mc LEFT JOIN '.C('DB_PREFIX').'materiel_type_msg as mt ON mc.type_id=mt.type_id')->where($where)->count();
        if (!$_GET['page'] && $_POST['page']) {
            $_GET['page'] = $_POST['page'];
        }
        $pageSize = 20;
        $totalPage = ceil($count / $pageSize);
        if ($_GET['page'] > $totalPage) {
            $list = array();
        } else {
            import('@.ORG.merchant_page');
            $p = new Page($count, $pageSize, 'page');
            $field = "mc.id,mc.receive_type,mc.receive_id,mc.receive_name,mc.receive_phone,mc.receive_num,mc.receive_time,mc.remark,mc.confirm_status,mc.confirm_time,mc.add_time,mc.last_time,mt.type_name";
            $list = $d_materiel_checkout->join('as mc LEFT JOIN '.C('DB_PREFIX').'materiel_type_msg as mt ON mc.type_id=mt.type_id')->field($field)->where($where)->order('`id` DESC')->limit($p->firstRow . ',' . $p->listRows)->select();
        }
        $arr = array(
            'count' => $count,
            'totalPage' => $totalPage,
            'page' => $_GET['page'],
            'list' => $list
        );
        $this->returnCode(0, $arr);
    }

    public function confirm_checkout() {
        $receive_id = I('receive_id');
        if (empty($receive_id)) {
            $this->returnCodeError('请使用正确工作人员身份进入');
        }
        $id = I('id');
        if (empty($id)) {
            $this->returnCodeError('请选择确认对象');
        }
        $d_materiel_checkout = M('Materiel_checkout');
        $checkout_info = $d_materiel_checkout->where(array('id' => $id,'receive_id' => $receive_id))->find();
        if (empty($checkout_info)) {
            $this->returnCodeError('确认对象不存在或者错误');
        } elseif ($checkout_info['confirm_status'] == 1) {
            $this->returnCodeError('该对象已经被确认');
        }
        $data = array(
            'confirm_status' => 1,
            'confirm_time' => time(),
        );
        $save_id = $d_materiel_checkout->where(array('id' => $id,'receive_id' => $receive_id))->data($data)->save();
        if (!$save_id) {
            $this->returnCodeError('操作失败！请重试~');
        }
        $arr = array(
            'id' => $save_id
        );
        $this->returnCode(0, $arr);

    }

    public function get_plan()
    {
        $village_id = I('village_id');
        if(!$village_id)
        {
            $this->returnCodeError('传参异常');
        }
        D('House_village')->deduction_points($village_id);
        echo 'success';die;
    }


    //4G微信远程开门设备 start
    //开门记录
    public function getOpenDoorLog()
    {
        $post = $_POST;
        if($post){
            D('Face_door_card_service')->openDoorLog($post);
        }
        echo json_encode(['code'=>1,'massage'=>'success']);die;
    }
    //4G微信远程开门设备 end

    //停车优惠券
    public function getParkCarCoupons()
    {
        $post = $_POST;
        if(!$post['village_id'] || !$post['m_id']){
            $this->returnCodeError('传参异常');
        }
        $data = D('House_village_park_coupons')->getParkCarCouponsList($post);
        $this->returnCode(0, $data);
    }
    //定时请求接口
    public function getParkCarCouponsCode()
    {
        $id = I('coupons_id');
        $random_code = I('random_code');
        if(!$id || !$random_code){
            $this->returnCodeError('传参异常');
        }
        $data = D('House_village_park_coupons')->getParkCarCoupon($id,$random_code);
        $this->returnCode(0, $data);
    }

    /**
     * 获取当前地址的天气及限号
     * User: zhanghan
     * Date: 2022/1/17
     * Time: 16:54
     */
    public function getTopWeatherTrafficInfo(){
        $village_id = I('village_id', 0, 'intval');
        // 获取小区信息
        $village_info = D('House_village')->get_village_info($village_id,'area_id');
        // 获取小区地址信息
        $area_name = D('Area')->name($village_info['area_id']);
        // 汉字全转拼音
        $pinyin = invoke_v20_service('\app\community\model\service\AreaService/getAreaPinYin',[$area_name]);

        $weather = '';
        $temperature = '';
        if(isset($pinyin['data']['retval']) && !empty($pinyin['data']['retval'])){
            $url = 'https://o2o-service.pigcms.com/weather.php?location='.$pinyin['data']['retval'];
            $res = httpRequest($url);
            $result = json_decode($res[1],true);
            if(!$result['error']){
                $weather = '今日'.$result['result']['cond_txt'];
                $temperature = $result['result']['tmp'].'℃';
            }
        }
        $data = [
            'weather' => $weather,
            'temperature' => $temperature,
            'traffic' => [
                'title' => '车辆限行',
                'limit_number' => '',
            ]
        ];
        $this->returnCode(0, $data);
    }

    /**
     * 获取猜你喜欢标题栏下的店铺列表
     * User: zhanghan
     * Date: 2022/1/17
     * Time: 19:42
     */
    public function getVillageGuessLikeStoreList(){
        $village_id = I('village_id', 0, 'intval');
        $guess_like_id = I('guess_like_id', 0, 'intval');

        $order = 'juli';
        $deliver_type = 'all';
        $lat = isset($_POST['lat']) ? htmlspecialchars($_POST['lat']) : 0;
        $long = isset($_POST['lng']) ? htmlspecialchars($_POST['lng']) : (isset($_POST['long']) ? htmlspecialchars($_POST['long']) : 0);
        $is_search = 0;
        $page = I('page', 0, 'intval');
        $search_type = '';
        $specialUrl = '';
        $limit = 6;
        // 检查猜你喜欢标题栏 参数是否正确
        $res = D('House_village_guess_like')->where(array('id' => $guess_like_id))->find();
        if (empty($res)){
            $this->returnCode(1001, $res,'猜你喜欢标题导航栏参数错误');
        }
        if($res['status'] == 0){
            $this->returnCode(1001, $res,'该标题导航栏已被禁用');
        }
        if($res['is_del'] == 1){
            $this->returnCode(1001, $res,'该标题导航栏已被删除');
        }

        $this->send_time_type = [
            L_('分钟'),
            L_('小时'),
            L_('天'),
            L_('周'),
            L_('月'),
        ];
        // 获取所有的店铺ID
        $store = D('House_village_guess_like_store')->where(array('guess_like_id' => $guess_like_id))->field('store_id')->select();
        $store_ids = array_column($store,'store_id');

        $merchantStoreShopDB = D('Merchant_store_shop');
        $where = array('deliver_type' => $deliver_type, 'order' => $order, 'lat' => $lat, 'long' => $long, 'page' => $page, 'search_type'=>$search_type,'special' => $specialUrl);
        $store_ids && $where['store_ids'] = $store_ids;
        $limit && $where['limit'] = 0;
        $where['show_method'] = 1;

        /*获取自营商家下的店铺*/
        if(C('config.open_kefu_url') && C('config.kefu_mer_id')>0){
            $store_arr=M('Merchant_store')->where(array('mer_id'=>C('config.kefu_mer_id')))->getField('store_id',true);
        }

        // 店铺分类
        $database_shop_category = D('Shop_category');
        $category_list = $database_shop_category->lists();

        $return = array();
        $lists = $merchantStoreShopDB->get_list_by_option($where,1,$is_search,$limit,true);
        foreach ($lists['shop_list'] as $row) {
            $temp = array();
            $temp['store_id'] = $row['store_id'];
            $temp['jdlq'] = $row['jdlq'];
            if(is_array($store_arr) && in_array($temp['store_id'], $store_arr)){
                $temp['is_self']=1;
            }else{
                $temp['is_self']=0;
            }
            $temp['name'] = html_entity_decode($row['name'], ENT_QUOTES);
            $temp['store_theme'] = $row['store_theme'];
            $temp['isverify'] = $row['isverify'];
            $temp['extra_price'] = $row['extra_price'];
            $temp['juli_wx'] = $row['juli'];
            $temp['range'] = $row['range'];
            $temp['image'] = $row['image'];
            if($row['logo']){
                $temp['image'] = replace_file_domain($row['logo']);
            }
            $temp['image'] = thumb_img($temp['image'],180,120,'fill');

            $temp['star'] = number_format($row['score_mean'],1);
            if($temp['star'] == '0.0'){
                $temp['star'] = '5.0';
            }
            $temp['month_sale_count'] = $row['sale_count'] + $row['virtual_sale_count'];
            $temp['shop_fitment_color'] = $row['shop_fitment_color'] ? $row['shop_fitment_color'] : '113533';			//背景色
            $temp['shop_fitment_front_color'] = 'ffffff';		//标题色
            $temp['is_new'] = ($row['create_time'] + 864000) < time() ? 0 : 1;
            $temp['delivery'] = $deliver_type == 'pick' ? 0 : $row['deliver'];//是否支持配送
            $temp['delivery'] = $temp['delivery'] ? true : false;
            $temp['delivery_time'] = $row['send_time'];//配送时长
            $temp['send_time_type'] = $row['send_time_type'];
            $temp['delivery_time_type'] = $this->send_time_type[$row['send_time_type']];
            $temp['delivery_price'] = getFormatNumber($row['basic_price']);//起送价
            $temp['delivery_money'] = getFormatNumber($row['delivery_fee']) ?: '0';//配送费
            $temp['delivery_system'] = $row['deliver_type'] == 0 || $row['deliver_type'] == 3 ? true : false;//是否是平台配送
            $temp['is_close'] = 1;
            $temp['deliver_type'] = $row['deliver_type'];
            if ($merchantStoreShopDB->checkTime($row)) {
                $temp['is_close'] = 0;
            }
            $temp['is_close'] = $temp['is_close'] ? $temp['is_close'] : $row['is_close'];
            $temp['time'] = $merchantStoreShopDB->getBuniessName($row);

            $temp['check_age_object'] = array();
            $temp['check_age_object']['age_tips_status0'] = 0;//0=正常 1=重新输入生日 2=未达到法定年龄
            $temp['check_age_object']['age_tips0'] = L_('澳洲法律规定X1岁以下的未成年人不能抽烟、喝酒，如果要购买烟酒类商品必须出示身份证件证明自己已满X1周岁。',$row['age_limit_buy']);
            $temp['check_age_object']['age_tips_title0'] = L_('您已达到购买烟酒产品法定年龄');
            $temp['check_age_object']['age_tips_status1'] = 1;//0=正常 1=重新输入生日 2=未达到法定年龄
            $temp['check_age_object']['age_tips1'] = L_('您购买的是烟酒类产品，所以我们需要确认您的年龄需满X1周岁或者以上。在递送时，您有可能被要求出示相关证件。',$row['age_limit_buy']);
            $temp['check_age_object']['age_tips_title1'] = L_('请输入您的生日信息');
            $temp['check_age_object']['age_tips_status2'] = 2;//0=正常 1=重新输入生日 2=未达到法定年龄
            $temp['check_age_object']['age_tips2'] = L_('澳洲法律规定X1岁以下的未成年人不能抽烟、喝酒，如果要购买烟酒类商品必须出示身份证件证明自己已满X1周岁。',$row['age_limit_buy']);
            $temp['check_age_object']['age_tips_title2'] = L_('您未达到购买烟酒产品法定年龄');
            $temp['check_age_object']['age_limit_buy'] = $row['age_limit_buy'];
            $temp['check_age_object']['check_age'] = false;//是否判断用户年龄
            if($row['age_limit_buy_switch'] == 1 && $row['age_limit_buy'] > 0){ // 1=开启验证
                $temp['check_age_object']['check_age'] = true;
            }

            if($is_search){
                $temp['goods_list'] = $row['goods_list'] ? $row['goods_list'] : array();
            }

            if($where['key']){
                $temp['name_arr'] = $row['name_arr'];
            }

            $temp['coupon_list'] = array();
            if ($row['is_invoice']) {
                $temp['coupon_list']['invoice'] = floatval($row['invoice_price']);
            }
// 			$temp['coupon_list']['isdiscountgoods'] = 0;
            if ($row['isDiscountGoods']) {
                $temp['coupon_list']['isdiscountgoods'] = 1;
            }
            if ($row['isdiscountsort']) {//店铺的商品分类折扣
                $temp['coupon_list']['isdiscountsort'] = 1;
            }
            if ($row['store_discount'] != 0 && $row['store_discount'] != 100) {
                $temp['coupon_list']['discount'] = $row['store_discount']/10;
            }
            $system_delivery = array();
            foreach ($row['system_discount'] as $row_d) {
                if ($row_d['type'] == 0) {//新单
                    $temp['coupon_list']['system_newuser'][] = array('money' => floatval($row_d['full_money']), 'minus' => floatval($row_d['reduce_money']),'order_count'=>$row_d['order_count'],'percentage_status'=>$row_d['percentage_status'],'usage_scenario'=>$row_d['usage_scenario']);
                } elseif ($row_d['type'] == 1) {//满减
                    $temp['coupon_list']['system_minus'][] = array('money' => floatval($row_d['full_money']), 'minus' => floatval($row_d['reduce_money']),'order_count'=>$row_d['order_count'],'percentage_status'=>$row_d['percentage_status'],'usage_scenario'=>$row_d['usage_scenario']);
                } elseif ($row_d['type'] == 2) {//配送
                    if ($row_d['full_money'] >= 0 && $row_d['reduce_money'] > 0) {
                        //$system_delivery[] = array('money' => floatval($row_d['full_money']), 'minus' => floatval($row_d['reduce_money']),'order_count'=>$row_d['order_count'],'percentage_status'=>$row_d['percentage_status']);
                        $temp['coupon_list']['system_minus'][] = array('money' => floatval($row_d['full_money']), 'minus' => floatval($row_d['reduce_money']),'order_count'=>$row_d['order_count'],'percentage_status'=>$row_d['percentage_status'],'type'=>$row_d['type'],'usage_scenario'=>$row_d['usage_scenario']);
                    }
                }
            }

            foreach ($row['merchant_discount'] as $row_m) {
                if ($row_m['type'] == 0) {
                    $temp['coupon_list']['newuser'][] = array('money' => floatval($row_m['full_money']), 'minus' => floatval($row_m['reduce_money']));
                } elseif ($row_m['type'] == 1) {
                    $temp['coupon_list']['minus'][] = array('money' => floatval($row_m['full_money']), 'minus' => floatval($row_m['reduce_money']));
                }
            }

            if ($row['deliver']) {
                if ($temp['delivery_system']) {
                    $system_delivery && $temp['coupon_list']['delivery'] = $system_delivery;
                } else {
                    if ($row['is_have_two_time']) {
                        if ($row['reach_delivery_fee_type2'] == 0) {
                            if ($row['basic_price'] > 0 && $row['delivery_fee2'] > 0) {
                                $temp['coupon_list']['delivery'][] = array('money' => floatval($row['basic_price']), 'minus' => floatval($row['delivery_fee2']));
                            }
                        } elseif ($row['reach_delivery_fee_type2'] == 1) {
                            //$temp['coupon_list']['delivery'] = array('money' => false, 'minus' => $row['delivery_fee']);
                        } elseif ($row['reach_delivery_fee_type2'] == 2) {
                            $row['delivery_fee2'] && $temp['coupon_list']['delivery'][] = array('money' => floatval($row['no_delivery_fee_value2']), 'minus' => floatval($row['delivery_fee2']));
                        }
                    } else {
                        if ($row['reach_delivery_fee_type'] == 0) {
                            if ($row['basic_price'] > 0 && $row['delivery_fee'] > 0) {
                                $temp['coupon_list']['delivery'][] = array('money' => floatval($row['basic_price']), 'minus' => floatval($row['delivery_fee']));
                            }
                        } elseif ($row['reach_delivery_fee_type'] == 1) {
                            //$temp['coupon_list']['delivery'] = array('money' => false, 'minus' => $row['delivery_fee']);
                        } elseif ($row['reach_delivery_fee_type'] == 2) {
                            $row['delivery_fee'] && $temp['coupon_list']['delivery'][] = array('money' => floatval($row['no_delivery_fee_value']), 'minus' => floatval($row['delivery_fee']));
                        }
                    }
                }

                // 平台免配送费设置
                if ($row['deliver_discount']) {
                    $temp['coupon_list']['delivery_free'] = $row['deliver_discount'];
                    $temp['deliver_discount'] = $row['deliver_discount'];
                }
            }
            $temp['coupon_count'] = count($temp['coupon_list']);

            $shop_new = new Shop_newAction();
            $temp['coupon_list'] = $shop_new->simpleParseCoupon($temp['coupon_list'],'array');

            //增加满赠活动
            $activity = D('Store_full_gift_activity')->getCurrentActivityByStoreId($row['store_id']);
            if ($activity) {
                $setting = D('Store_full_gift_activity')->getSettingByActivityId($activity['id']);
                if ($setting) {
                    if($setting[0]['full_price'] > 0){
                        array_push($temp['coupon_list'], ['type' => 'full_gift', 'text' => L_('满') . C('config.Currency_symbol') . $setting[0]['full_price'] . L_('得赠品')]);
                    }else{
                        array_push($temp['coupon_list'], ['type' => 'full_gift', 'text' => L_('下单得赠品')]);
                    }
                }
            }

            $temp['deliver_name'] = isset($this->config['deliver_name']) && !empty($this->config['deliver_name']) ? $this->config['deliver_name'] : L_('平台配送');

            // 显示描述 所属分类
            if ($row['preference_desc']) {
                // 优选 主推描述
                $temp['preference_desc'] = $row['preference_desc'];
            }else{
                // 前三子分类
                $condition_shop_category['store_id'] = $row['store_id'];
                $relation_ids = array_column(D('Shop_category_relation')->field(true)->where($condition_shop_category)->select(), 'cat_id') ;
                $category_arr = array();
                $index = 0;
                foreach ($category_list as $_cate) {
                    if ($index>=3) {
                        break;
                    }
                    foreach ($_cate['son_list'] as $_sub_cate) {
                        if ($index>=3) {
                            break;
                        }
                        if (in_array($_sub_cate['cat_id'], $relation_ids)) {
                            $index ++;
                            $category_arr[] = $_sub_cate['cat_name'];
                        }
                    }
                }
                $temp['category_arr'] = $category_arr;
            }

            $temp['next_date']  = (object)array();//下一阶段营业时间
            $temp['is_advance'] = false;

            if($temp['is_close']){
                $next_date = D('Merchant_store_open_time')->get_next_time($temp['store_id']);
                $temp['next_date'] = $next_date;
                if($next_date['type']<>3){
                    $temp['is_advance'] = true;
                }
            }
            $temp['current_liveshow_id'] = $row['current_liveshow_id'];

            // 店铺跳转地址
            if($res['store_type'] == 0){
                // 外卖店铺
                $temp['url'] = $this->config['site_url'].'/packapp/plat/pages/shop_new/shopDetail/shopDetail?store_id='.$row['store_id'];
            }else{
                // 非外卖
                $temp['url'] = $this->config['site_url'].'/packapp/platn/pages/store/v1/home/index?store_id='.$row['store_id'];
            }

            $return[] = $temp;

            //热门关键词
            $tmp_key = explode(' ',$row['search_keywords']);
            if(!empty($tmp_key)){
                foreach($tmp_key as $key=>$value){
                    if(empty($value)){
                        unset($tmp_key[$key]);
                    }
                }
            }
            if(!empty($tmp_key)){
                $hot_keywords = array_unique(array_merge($hot_keywords,$tmp_key));
            }
        }
        $this->returnCode(0, $return);
    }

    /**
     * 处理多宫格数据列表
     * User: zhanghan
     * Date: 2022/2/8
     * Time: 17:51
     * @param $village_id
     * @param $grid
     * @return array|mixed
     */
    public function dealGridList($village_id,$village_modules,$grid){
        $grid_list = invoke_v20_service('\app\mall\model\service\MallHomeDecorateService/getSixList', [0,1,$village_id,$grid])['data']['retval'];
        $type = 8;
        if($grid == 3){
            $type = 9;
        }
        // 总平台权限
        //$res = $this->dealSysVisualizeAssign($village_id,$type);
        if(isset($village_modules['switch']) && intval($village_modules['switch']) > 0){
            $grid_list2 = invoke_v20_service('\app\mall\model\service\MallHomeDecorateService/getSixList', [0,1,0,$grid])['data']['retval'];
            if(!empty($grid_list2)){
                $grid_list = array_merge($grid_list,$grid_list2);
            }
        }
        if(!empty($grid_list)){
            foreach ($grid_list as &$vva){
                foreach ($vva['related_goods'] as $k1 => $v1){
                    if(in_array($vva['type'],['limited','bargain','group'])){
                        $vva['related_goods'][$k1]['url'] = $this->config['site_url'].'/packapp/plat/pages/shopmall_third/commodity_details?goods_id='.$v1['goods_id'].'&source=village';
                    }
                }
                // 三宫格
                if($grid == 3){
                    switch ($vva['type']){
                        case 'bargain':
                            $vva['url'] = $this->config['site_url'].'/packapp/plat/pages/shopmall_third/bargaining';
                            break;
                        case 'limited':
                            $vva['url'] = $this->config['site_url'].'/packapp/plat/pages/shopmall_third/flashSale';
                            break;
                        default :
                            $vva['url'] = $this->config['site_url'].'/packapp/plat/pages/shopmall_third/makeGroup';
                            break;
                    }
                }
            }

            //根据字段 sort 对数组 $grid_list 进行降序排列
            $sort = array_column($grid_list,'sort');
            array_multisort($sort,SORT_DESC,$grid_list);

            // 四宫格小于四个商品不展示
            if($grid == 4 && count($grid_list[0]['related_goods']) < 4){
                return [];
            }

            return $grid_list[0];
        }else{
            return [];
        }
    }

    /**
     * 处理可视化页面总平台设置小区权限 小区是否有相关权限
     * User: zhanghan
     * Date: 2022/2/8
     * Time: 17:34
     * @param $village_id
     * @param $type
     * @return bool
     */
    public function dealSysVisualizeAssign($village_id,$type){
        if(empty($village_id) || empty($type)){
            $this->returnCode('20090005');
        }
        $switch = C('config.house_visualize_switch') ? C('config.house_visualize_switch') : 0;
        // 总平台权限
        if($switch > 0){
            $assign_type = D('House_visualize_assign')->house_visualize_assign($village_id,$type);

            if(!$assign_type['type_0'] && $assign_type['type_'.$type]){
                return true;
            }
        }
        return false;
    }

    //todo 寻求帮助
    public function getAskHelp(){
        $village_id = I('village_id', 0, 'intval');
        if (empty($village_id)) {
            $this->returnCode('20090005');
        }
        $info=D('House_village_info')->getAskHelp($this->config,$village_id);
        if($info['error']){
            $this->returnCode(0, $info['data']);
        }else{
            $this->returnCode('20090005',[],$info['data']);
        }
    }
}
?>