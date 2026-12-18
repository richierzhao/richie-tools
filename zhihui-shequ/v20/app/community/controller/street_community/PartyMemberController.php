<?php
/**
 * 党员管理相关
 * @author weili
 * @date 2020/9/16
 */

namespace app\community\controller\street_community;


use app\community\controller\CommunityBaseController;
use app\community\model\service\PartyMemberService;
class PartyMemberController extends CommunityBaseController
{
    /**
     * Notes: 获取党员信息列表
     * @return \json
     * @author: weili
     * @datetime: 2020/9/16 13:44
     */
    public function getList(){
        if ($this->adminUser['area_type']==1) {
            $street_id = 0;
            $community_id = $this->adminUser['area_id'];
        } else {
            $street_id = $this->adminUser['area_id'];
            $community_id = 0;
        }
        if(!$street_id && !$community_id){
            return api_output_error(1001,'必传参数缺失');
        }
        $servicePartyMember = new PartyMemberService();
        $page = $this->request->param('page','1','intval');
        $name = $this->request->param('name','','trim');
        $phone = $this->request->param('phone','','trim');
        $party_status = $this->request->param('party_status',0,'intval');
        $keyword = [
            'name'=>$name,
            'phone'=>$phone,
            'party_status'=>$party_status,
        ];
        $limit = 10;
        if(isset($this->adminUser['street_worker']) && !empty($this->adminUser['street_worker']) && !empty($this->adminUser['street_worker']['village_ids'])){
            $village_ids=explode(',',$this->adminUser['street_worker']['village_ids']);
            if(!empty($village_ids)){
                $keyword['village_ids']=$village_ids;
            }
        }
        try {
            $list = $servicePartyMember->getList($street_id,$page,$limit,$keyword, $community_id);
        }catch (\Exception  $e){
            return api_output_error(-1, $e->getMessage());
        }
        $list['total_limit'] = $limit;
        return api_output(0, $list, "成功");
    }

    /**
     * Notes: 编辑党员资料
     * @return \json
     * @author: weili
     * @datetime: 2020/9/17 15:35
     */
    public function editPartyMember()
    {
        $post = $this->request->param();
        $servicePartyMember = new PartyMemberService();
        try {
            $res= $servicePartyMember->editPartyMember($post);
        }catch (\Exception  $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($res)
        {
            return api_output(0, $res, "成功");
        }else{
            return api_output_error(-1, "失败");
        }

    }

    /**
     * Notes: 获取用户资料
     * @return \json
     * @author: weili
     * @datetime: 2020/9/16 15:35
     */
    public function getPartyMemberInfo()
    {
        $street_id = $this->adminUser['area_id'];
        $area_type = $this->adminUser['area_type'];
        if(!$street_id){
            return api_output_error(1001,'必传参数缺失');
        }
        $id = $this->request->param('id',0,'intval');
        if(!$id){
            return api_output_error(1001,'必传参数缺失');
        }
        $servicePartyMember = new PartyMemberService();
        try {
            $data = $servicePartyMember->getInfo($id,$street_id,$area_type);
        }catch (\Exception  $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $data, "成功");
    }
    public function upload(){
        $file = $this->request->file('img');
        // 上传到本地服务器
        $savename = \think\facade\Filesystem::disk('public_upload')->putFile( 'party',$file);
        if(strpos($savename,"\\") !== false){
            $savename = str_replace('\\','/',$savename);
        }
        $imgurl = '/upload/'.$savename;
        $params = ['savepath'=>'/upload/' . $imgurl];
        invoke_cms_model('Image/oss_upload_image',$params);
        return api_output(0, $imgurl, "成功");
    }
}