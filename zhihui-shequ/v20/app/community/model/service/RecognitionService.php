<?php


namespace app\community\model\service;

use net\Http as Http;

class RecognitionService
{
    /**
     * 获取临时二维码
     * @author lijie
     * @date_time 2021/06/28
     * @param $qrcodeId
     * @return array
     * @throws \think\Exception
     */
    public function getTmpQrcode($qrcodeId){
        $appid     = cfg('wechat_appid');
        $appsecret = cfg('wechat_appsecret');

        if(empty($appid) || empty($appsecret)){
            throw new \think\Exception("请联系管理员配置【AppId】【 AppSecret】");
        }
        $httpObj = new Http();
        //微信授权获得access_token
        $accessTokenArray = (new \app\common\model\service\weixin\AccessTokenExpiresService)->getAccessToken();
        if ($accessTokenArray['errcode']) {
            throw new \think\Exception('获取access_token发生错误：错误代码' . $accessTokenArray['errcode'] .',微信返回错误信息：' . $accessTokenArray['errmsg']);
        }
        $accessToken = $accessTokenArray['access_token'];

        $qrcode_url='https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token='.$accessToken;
        $post_data['expire_seconds'] = 2592000;
        $post_data['action_name'] = 'QR_SCENE';
        $post_data['action_info']['scene']['scene_id'] = $qrcodeId;

        $json = $httpObj->curlPost($qrcode_url,json_encode($post_data));
        if (!$json['errcode']){
            return(array('error_code'=>true,'id'=>$qrcodeId,'ticket'=>'https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket='.urlencode($json['ticket'])));
        }else{
            return(array('error_code'=>false,'msg'=>L_('发生错误：错误代码 ').$json['errcode'].L_('，微信返回错误信息：').$json['errmsg']));
        }
    }
}