<?php
/**
 * @author : liukezhu
 * @date : 2022/1/17
 */
class HardwareBrandModel extends Model{

    public $config;
    public $http;
    public function _initialize() {
        parent::_initialize();
        import('ORG.Net.Http');
        $this->http = new Http();
        $this->config=[
            'base_url'=>'https://o2o-service.pigcms.com/'
        ];
    }

    /**
     * 获取品牌
     * @author: liukezhu
     * @date : 2022/1/17
     * @return array
     */
    public function getBrand($type=0){
        $data=[];
        $key=md5('getBrand');
        if (!$type){
            if(S($key)){
                return json_decode(S($key),true);
            }
        }
        $url=$this->config['base_url'].'hardwareBrand.php?type='.$type;
        $return = $this->http->curlGet($url);
        if(!empty($return)){
            $return=json_decode($return,true);
            foreach ($return['data'] as $v){
                $data[]=[
                    'id'=>$v['id'],
                    'key'=>trim($v['brand_key']),
                    'title'=>trim($v['title']),
                    'sub_title'=>trim($v['sub_title']),
                ];
            }
            S($key,json_encode($data,JSON_UNESCAPED_UNICODE),86400);
        }
        return $data;
    }


    /**获取品牌下面类型
     * @author: liukezhu
     * @date : 2022/1/17
     * @return array
     */
    public function getType($brand_id=0,$type=0){
        $url=$this->config['base_url'].'hardwareBrandSeries.php';
        $brand_id=intval($brand_id);
        $type=intval($type);
        $key=md5('getBrandType');
        $params=[];
        if($brand_id){
            $params['brand_id']=$brand_id;
        }
        if($type){
            $params['sub_series_type']=$type;
        }
        if($params){
            $url.='?'.http_build_query($params);
        }
        if(!$brand_id ){
            if(S($key)){
                return json_decode(S($key),true);
            }
        }
        $return =$this->http->curlGet($url);
        $data=[];
        if(!empty($return)){
            $return=json_decode($return,true);
            foreach ($return['data'] as $v){
                $data[]=[
                    'id'=>$v['id'],
                    'brand_id'=>$v['brand_id'],
                    'key'=>trim($v['series_key']),
                    'title'=>trim($v['series_title']),
                    'sub_title'=>trim($v['series_title']),
                    'sub_series_type'=>trim($v['sub_series_type']),
                    'hardware_config'=>$v['hardware_config'],
                    'device_type'=>$v['device_type'],
                ];
            }
        }
        if(!$brand_id && $data){
            S($key,json_encode($data,JSON_UNESCAPED_UNICODE),86400);
        }
        return $data;
    }
}