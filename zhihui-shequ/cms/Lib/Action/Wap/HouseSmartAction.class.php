<?php
/**
 * 智能充电桩
 * Created by PhpStorm.
 * User: wanzy
 * DateTime: 2020/6/18 17:30
 */
class HouseSmartAction extends BaseAction{

    /**
     * Notes: 针对智能充电桩的页面跳转处理
     * User: wanzy
     * DateTime: 2020/6/18 17:34
     */
    public function index() {
        $id = I('id');
        if(!$id){
            $this->error_tips('非法访问');
        }
        // 数据重定向
        $database_house_smart_charging  = D('House_smart_charging');
        $info = $database_house_smart_charging->where(['id'=>$id])->find();
        if (!$info) {
            $this->error_tips('访问对象不存在');
        }
        $base_url = D('House_village')->base_url;
        $site_url = $this->config['site_url'];
        $referer_url = $base_url . 'pages/village/my/AIcharge?id='.$id;
        $url = $site_url.$referer_url;
        redirect($url);
    }
}