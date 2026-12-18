<?php
/**
 * Created by PhpStorm.
 * User: 郭先森
 * Date: 2019/12/18
 * Time: 10:16
 */
class WisdomQrcodeAction extends BaseAction
{
    protected $village_id;
    protected $village;

    public function _initialize()
    {
        parent::_initialize();

        $this->village_id = $this->house_session['village_id'];
        $this->village = M('House_village')->where(array('village_id' => $this->village_id))->find();
        if (empty($this->village)) {
            $this->error('该' . C('config.house_name') . '不存在！');
        }
    }

    public function cate_index()
    {
        if (!in_array(426, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }

        $where['village_id'] = $this->village_id;
        $count_user = D('Wisdom_qrcode_cate')->where($where)->count();
        import('@.ORG.merchant_page');
        $p = new Page($count_user, 20, 'page');
        $dataList = D('Wisdom_qrcode_cate')->where($where)->limit($p->firstRow . ',' . $p->listRows)->select();
        $this->assign('dataList',$dataList);
        $this->assign('pagebar',$p->show());

        $this->display();
    }

    public function cate_add()
    {
        if (!in_array(541, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            if(!$_POST['cate_name']){
                $this->error('名称不能为空!');
            }
            $data['distance'] = $_POST['distance']?$_POST['distance']:0;
            $data['cate_name'] = $_POST['cate_name'];
            $data['add_time'] = time();
            $data['village_id'] = $this->village_id;
            $inset_id = D('Wisdom_qrcode_cate')->data($data)->add();
            if($inset_id){
                $this->success('添加成功！',U('cate_index'));
            }else{
                $this->error('添加失败');
            }
        }else{
            $this->display();
        }

    }
    public function cate_edit()
    {
        if (!in_array(542, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $id = $_POST['id'];
            $data['distance'] = $_POST['distance']?$_POST['distance']:0;
            $data['cate_name'] = $_POST['cate_name'];
            $result = D('Wisdom_qrcode_cate')->where(array('id'=>$id))->data($data)->save();
            if($result !== false){
                $this->success('修改成功！',U('cate_index'));
            }else{
                $this->error('修改失败！请重试。');
            }
        }else{
            $id = $_GET['id'];
            $cate = D('Wisdom_qrcode_cate')->where(array('id'=>$id))->find();
            $this->assign('cate',$cate);
            $this->display();
        }

    }

    public function cate_del()
    {
        if (!in_array(543, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }

        //介绍字段
        $qrcode_field_cate = M('Wisdom_qrcode_field_cate')->where(array('cate_id'=>$_GET['id']))->find();
        if($qrcode_field_cate){

            //介绍字段配置项
            $qrcode_cate_field_cate_config = M('Wisdom_qrcode_cate_field_cate_config')->where(array('field_cate_id'=>$qrcode_field_cate['id']))->find();
            if($qrcode_cate_field_cate_config){
                $this->error('请先删除当前设备介绍字段管理下面的配置项列表');
            }else{
                $this->error('请先删除当前设备介绍字段管理列表');
            }
        }

        //二维码
        $qrcode = M('Wisdom_qrcode')->where(array('cate_id'=>$_GET['id']))->find();
        if($qrcode){
            $this->error('请删除当前类别下的所有二维码!');
        }

        //记录内容管理
        $record_cate = M('Wisdom_qrcode_record_cate')->where(array('cate_id'=>$_GET['id']))->find();
        if($record_cate){
            $qrcode_record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where(array('record_cate_id'=>$record_cate['id']))->find();
            if($qrcode_record_cate_field_config){
                $this->error('请先删除当前记录记录内容管理列表下面的配置项列表');
            }else{
                $this->error('请先删除当前记录记录内容管理列表');
            }
        }

        //负责人
        $qrcode_person = M('Wisdom_qrcode_person')->where(array('cate_id'=>$_GET['id']))->find();
        if($qrcode_person){
            $this->error('删除当前类别下的所有的负责人!');
        }

        $id =  D('Wisdom_qrcode_cate')->where(array('id'=>$_GET['id']))->delete();

        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }

    }

    public function cate_field_index()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $where['cate_id'] = $_GET['cate_id'];
        $count_user = D('Wisdom_qrcode_cate')->where($where)->count();
        import('@.ORG.merchant_page');
        $p = new Page($count_user, 20, 'page');
        $dataList = M('Wisdom_qrcode_field_cate')->where($where)->limit($p->firstRow . ',' . $p->listRows)->select();
        $this->assign('dataList',$dataList);
        $this->assign('pagebar',$p->show());
        $this->display();
    }


    public function cate_field_add()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            if(!$_POST['field_name']){
                $this->error('名称不能为空!');
            }
            $data['cate_id'] = $_POST['cate_id'];
            $data['field_name'] = $_POST['field_name'];
            $data['sort'] = $_POST['sort'];
            $data['add_time'] = time();
            $data['village_id'] = $this->village_id;
            $inset_id = M('Wisdom_qrcode_field_cate')->data($data)->add();
            if($inset_id){
                $this->success('添加成功！',U('cate_field_index',array('cate_id'=>$_GET['cate_id'])));
            }else{
                $this->error('添加失败');
            }
        }else{
            $this->display();
        }

    }

    public function cate_field_edit()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $id = $_POST['id'];
            $data['field_name'] = $_POST['field_name'];
            $data['sort'] = $_POST['sort'];
            $result = M('Wisdom_qrcode_field_cate')->where(array('id'=>$id))->data($data)->save();
            if($result !== false){
                $this->success('修改成功！',U('cate_field_index',array('cate_id'=>$_GET['cate_id'])));
            }else{
                $this->error('修改失败！请重试。');
            }
        }else{
            $id = $_GET['id'];
            $cate = D('Wisdom_qrcode_field_cate')->where(array('id'=>$id))->find();
            $this->assign('cate',$cate);
            $this->display();
        }

    }

    public function cate_field_del()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $qrcode_cate_field_cate_config = M('Wisdom_qrcode_cate_field_cate_config')->where(array('field_cate_id'=>$_GET['id']))->find();
        if($qrcode_cate_field_cate_config){
            $this->error('请先删除当前设备介绍字段管理下面的配置项列表');
        }
        $id =  M('Wisdom_qrcode_field_cate')->where(array('id'=>$_GET['id']))->delete();
        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }

    }

    public function cate_field_cate_config_index()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $field_cate_id = $_GET['field_cate_id'];
        $dataList = M('Wisdom_qrcode_cate_field_cate_config')->where(array('field_cate_id'=>$field_cate_id))->select();
        $this->assign('dataList',$dataList);
        $this->display();
    }

    public function cate_field_cate_config_add()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            if(empty($_POST['title'])){
				$this->error('名称不能为空!');
            }
			if(!isset($_POST['key']) || empty($_POST['key'])){
				$_POST['key'] = uniqid() . generate_password(8);
            }
            if(empty($_POST['key'])){
                $this->error('唯一标识不能为空!');
            }
            $cate = D('Wisdom_qrcode_cate_field_cate_config')->where(array('key'=>$_POST['key']))->find();
            if($cate){
                $this->error('标识必须唯一!');
            }
            $data['title'] = $_POST['title'];
            $data['field_cate_id'] = $_POST['field_cate_id'];
            $data['field_sort'] = $_POST['field_sort'];
            $data['type'] = $_POST['type'];
            $data['key'] = $_POST['key'];
            $data['add_time'] = time();
            $inset_id = M('Wisdom_qrcode_cate_field_cate_config')->data($data)->add();
            if($inset_id){
                $this->success('添加成功！');
                //$this->success('添加成功！',U('cate_field_cate_config_index',array('field_cate_id'=>$_POST['field_cate_id'])));
            }else{
                $this->error('添加失败');
            }
        }else{
            $this->display();
        }
    }

    public function cate_field_cate_config_edit()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $where['acid'] = $_POST['id'];
            $cate = D('Wisdom_qrcode_cate_field_cate_config')->where($where)->find();
            if(!$cate){
                $this->error('数据不存在!');
            }
            $id = $_POST['id'];
            $data['title'] = $_POST['title'];
            $data['field_sort'] = $_POST['field_sort'];
            $data['type'] = $_POST['type'];
            if(empty($cate['key'])){
                $data['key'] = uniqid() . generate_password(8);
            }
            $result = M('Wisdom_qrcode_cate_field_cate_config')->where(array('acid'=>$id))->data($data)->save();
            if($result !== false){
                $this->success('修改成功！');
//                $this->success('修改成功！',U('cate_field_cate_config_index',array('field_cate_id'=>$_POST['field_cate_id'])));
            }else{
                $this->error('修改失败！请重试。');
            }
        }else{
            $id = $_GET['id'];
            $cate = D('Wisdom_qrcode_cate_field_cate_config')->where(array('acid'=>$id))->find();

            $this->assign('cate',$cate);
            $this->display();

        }
    }

    public function cate_field_cate_config_del()
    {
        if (!in_array(544, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $id =  M('Wisdom_qrcode_cate_field_cate_config')->where(array('acid'=>$_GET['id']))->delete();
        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }
    }

    //二维码管理
    public function qrcode_index()
    {
        if (!in_array(545, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }

        $where['cate_id'] = $_GET['cate_id'];
        $count_user = M('Wisdom_qrcode')->where($where)->count();
        import('@.ORG.merchant_page');
        $p = new Page($count_user, 20, 'page');
        $dataList = M('Wisdom_qrcode')->where($where)->limit($p->firstRow . ',' . $p->listRows)->select();
        $this->assign('dataList',$dataList);
        $this->assign('pagebar',$p->show());

        $base_url = D('House_village')->base_url;

        //二维码
        $qrcode_url = $this->config['site_url'].$base_url.'pages/village/smartQRcode/elevatorManagement';
        $this->assign('qrcode_url',$qrcode_url);
        $this->assign('village_id',$this->village_id);
        $this->display();

    }

    public function qrcode_add()
    {
        if (!in_array(545, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $cate_id = $_POST['cate_id'];
            if(empty($_POST['name'])){
                $this->error('二维码名称必须填!');
            }
            if(empty($_POST['image_path'])){
                $this->error('设备logo必须填!');
            }
            if(empty($_POST['long_lat'])){
                $this->error('经纬度必须填!');
            }
            $data['name'] = $_POST['name'];
            $long_lat = explode(',',$_POST['long_lat']);
            $data['long'] = $long_lat[0];
            $data['lat'] = $long_lat[1];
            $data['image_path'] = $_POST['image_path'];
            $data['add_time'] = time();
            $data['cate_id'] = $_POST['cate_id'];
            $data['num_id'] = $_POST['num_id'];
            unset($_POST['name']);
            unset($_POST['image_path']);
            unset($_POST['long_lat']);
            unset($_POST['cate_id']);
            unset($_POST['num_id']);
//            var_dump(json_encode($_POST));die;
            $data['entication_field'] = serialize($_POST);
            //var_dump($data);die;
            $insert_id = M('Wisdom_qrcode')->data($data)->add();
            if($insert_id){
                $this->success('添加成功！',U('qrcode_index',array('cate_id'=>$cate_id)));
            }else{
                $this->error('添加失败');
            }

        }else{
            $cate_id = $_GET['cate_id'];
            $dataList = M('Wisdom_qrcode_field_cate')->where(array('cate_id'=>$cate_id))->select();
            if($dataList){
                foreach($dataList as $k=>&$v){
                    $v['field_cate_test'] = M('Wisdom_qrcode_cate_field_cate_config')->where(array('field_cate_id'=>$v['id']))->select();
                }
            }
//            echo '<pre>';
//            var_dump($dataList);die;
            $this->assign('dataList',$dataList);
            $this->display();
        }
    }

    public function qrcode_edit()
    {
        if (!in_array(545, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $cate_id = $_POST['cate_id'];
            $id = $_POST['id'];
            if(empty($_POST['name'])){
                $this->error('二维码名称必须填!');
            }
            if(empty($_POST['image_path'])){
                $this->error('设备logo必须填!');
            }
            if(empty($_POST['long_lat'])){
                $this->error('经纬度必须填!');
            }

            $data['name'] = $_POST['name'];
            $long_lat = explode(',',$_POST['long_lat']);
            $data['long'] = $long_lat[0];
            $data['lat'] = $long_lat[1];
            $data['image_path'] = $_POST['image_path'];
            $data['add_time'] = time();
            $data['cate_id'] = $_POST['cate_id'];
            $data['num_id'] = $_POST['num_id'];
            unset($_POST['name']);
            unset($_POST['image_path']);
            unset($_POST['long_lat']);

            unset($_POST['cate_id']);
            unset($_POST['id']);
            unset($_POST['num_id']);
            $data['entication_field'] = serialize($_POST);

            $insert_id = M('Wisdom_qrcode')->where(array('id'=>$id))->data($data)->save();
            if($insert_id){
                $this->success('修改成功！',U('qrcode_index',array('cate_id'=>$cate_id)));
            }else{
                $this->error('修改失败');
            }
        }else{
            $id = $_GET['id'];
            $cate = D('Wisdom_qrcode')->where(array('id'=>$id))->find();

            $cate['entication_field'] = unserialize($cate['entication_field']);
//            echo '<pre>';
//            var_dump($cate['entication_field']);die;
            $cate_id = $_GET['cate_id'];
            $dataList = M('Wisdom_qrcode_field_cate')->where(array('cate_id'=>$cate_id))->select();
            if($dataList){
                foreach($dataList as $k=>&$v){
                    $v['field_cate_test'] = M('Wisdom_qrcode_cate_field_cate_config')->where(array('field_cate_id'=>$v['id']))->select();
                }
            }
            $this->assign('dataList',$dataList);
            $this->assign('cate',$cate);
            $this->display();
        }
    }

    public function qrcode_del()
    {
        if (!in_array(545, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $id =  M('Wisdom_qrcode')->where(array('id'=>$_GET['id']))->delete();
        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }
    }

    public function record_cate_index()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $where['cate_id'] = $_GET['cate_id'];
        $count_user = D('Wisdom_qrcode_record_cate')->where($where)->count();
        import('@.ORG.merchant_page');
        $p = new Page($count_user, 20, 'page');
        $dataList = M('Wisdom_qrcode_record_cate')->where($where)->limit($p->firstRow . ',' . $p->listRows)->select();
        $this->assign('dataList',$dataList);
        $this->assign('pagebar',$p->show());
        $this->display();

    }

    public function record_cate_add()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
       if(IS_POST){
           $cate_id = $_POST['cate_id'];
           $data['record_name'] = $_POST['record_name'];
           $data['sort'] = $_POST['sort'];
           $data['add_time'] = time();
           $data['status'] = $_POST['status'];
           $data['cate_id'] = $_POST['cate_id'];
           $insert_id = M('Wisdom_qrcode_record_cate')->data($data)->add();
           if($insert_id){
               $this->success('添加成功！',U('record_cate_index',array('cate_id'=>$cate_id)));
           }else{
               $this->error('添加失败');
           }
       }else{
           $this->display();
       }
    }

    public function record_cate_edit()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $id = $_POST['id'];

            $data['record_name'] = $_POST['record_name'];
            $data['sort'] = $_POST['sort'];
            $data['status'] = $_POST['status'];
//            var_dump($data);die;
            $result = M('Wisdom_qrcode_record_cate')->where(array('id'=>$id))->data($data)->save();
            if($result !== false){
                $this->success('修改成功！',U('record_cate_index',array('cate_id'=>$_GET['cate_id'])));
            }else{
                $this->error('修改失败！请重试。');
            }
        }else{
            $id = $_GET['id'];
            $cate = D('Wisdom_qrcode_record_cate')->where(array('id'=>$id))->find();
            $this->assign('cate',$cate);
            $this->display();
        }
    }

    public function record_cate_del()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $qrcode_record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where(array('record_cate_id'=>$_GET['id']))->find();
        if($qrcode_record_cate_field_config){
            $this->error('请先删除当前记录记录内容管理列表下面的配置项列表');
        }
        $id =  M('Wisdom_qrcode_record_cate')->where(array('id'=>$_GET['id']))->delete();
        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }
    }

    public function record_cate_field_config_index()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $record_cate_id = $_GET['record_cate_id'];
        $dataList = M('Wisdom_qrcode_record_cate_field_config')->where(array('record_cate_id'=>$record_cate_id))->order('sort desc,acid desc')->select();
        $this->assign('dataList',$dataList);
        $this->display();
    }

    public function record_cate_field_config_add()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }

        if(IS_POST){
            if(empty($_POST['title'])){
                $this->error('名称不能为空!');
            }
            if(empty($_POST['key'])){
                $this->error('唯一标识不能为空!');
            }
            $record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where(array('key'=>$_POST['key']))->find();
            if($record_cate_field_config){
                $this->error('唯一标识已存在!');
            }
            if($_POST['type'] == 3){
                if(empty($_POST['title'])){
                    $this->error('单选内容不能为空!');
                }
            }
            $data['title'] = $_POST['title'];
            $data['sort'] = $_POST['sort'];
            $data['type'] = $_POST['type'];
            $data['key'] = $_POST['key'];
            $data['is_must'] = $_POST['is_must'];
            $data['add_time'] = time();
            $data['record_cate_id'] = $_POST['record_cate_id'];
            if($_POST['use_field']){
                $data['use_field'] = implode(',',explode(PHP_EOL, $_POST['use_field']));
            }
            $inset_id = M('Wisdom_qrcode_record_cate_field_config')->data($data)->add();
            if($inset_id){
                $this->success('添加成功！',U('record_cate_field_config_index',array('record_cate_id'=>$_POST['record_cate_id'],'cate_id'=>$_POST['cate_id'])));
            }else{
                $this->error('添加失败');
            }

        }else{
            $this->display();
        }
    }

    public function record_cate_field_config_edit()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            $id = $_POST['id'];
            if(empty($_POST['title'])){
                $this->error('名称不能为空!');
            }
            if(empty($_POST['key'])){
                $this->error('唯一标识不能为空!');
            }
            $where['acid'] = array('neq',$_POST['id']);
            $record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where($where)->where(array('key'=>$_POST['key']))->find();
            if($record_cate_field_config){

                $this->error('唯一标识已存在!');
            }
            if($_POST['type'] == 3){
                if(empty($_POST['title'])){
                    $this->error('单选内容不能为空!');
                }
            }
            $data['title'] = $_POST['title'];
            $data['sort'] = $_POST['sort'];
            $data['type'] = $_POST['type'];
            $data['key'] = $_POST['key'];
            $data['is_must'] = $_POST['is_must'];
            $data['record_cate_id'] = $_POST['record_cate_id'];
            if($_POST['type'] == 3){
                if($_POST['use_field']){
                    $data['use_field'] = implode(',',explode(PHP_EOL, $_POST['use_field']));
                }
            }else{
                $data['use_field'] = '';
            }

            $inset_id = M('Wisdom_qrcode_record_cate_field_config')->where(array('acid'=>$id))->data($data)->save();
            if($inset_id){
                $this->success('修改成功！',U('record_cate_field_config_index',array('record_cate_id'=>$_POST['record_cate_id'],'cate_id'=>$_POST['cate_id'])));
            }else{
                $this->error('修改失败');
            }
        }else{
            $id = $_GET['id'];
            $cate = D('Wisdom_qrcode_record_cate_field_config')->where(array('acid'=>$id))->find();
            if($cate['use_field']){
                $cate['use_field'] = implode(PHP_EOL,explode(',',$cate['use_field']));
            }

            $this->assign('cate',$cate);
            $this->display();
        }
    }

    public function record_cate_field_config_del()
    {
        if (!in_array(546, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $id =  M('Wisdom_qrcode_record_cate_field_config')->where(array('acid'=>$_GET['id']))->delete();
        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }
    }


    //负责人
    public function perpon_index()
    {
        if (!in_array(547, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $where['cate_id'] = $_GET['cate_id'];
        $count_user = D('Wisdom_qrcode_person')->where($where)->count();
        import('@.ORG.merchant_page');
        $p = new Page($count_user, 20, 'page');
        $dataList = M('Wisdom_qrcode_person')->where($where)->order('id desc')->limit($p->firstRow . ',' . $p->listRows)->select();
        foreach($dataList as $k=>&$v){
           $house_worker =  D('House_worker')->where(array('wid'=>$v['uid'],'village_id'=>$this->village_id,'del' => 0))->find();
            if($house_worker){
                $v['name']=$house_worker['name'];
            }
        }

        $this->assign('dataList',$dataList);
        $this->assign('pagebar',$p->show());
        $this->display();

    }

    public function perpon_add()
    {
        if (!in_array(547, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
           $data['uid'] = $_POST['uid'];
           $data['user_phone'] = $_POST['user_phone'];
           $data['record_type'] = $_POST['record_type'];
            if($_POST['record_type'] == 1){//每日
               $data['record_time'] = '';
            }elseif($_POST['record_type'] == 2){//每周

               $data['record_time'] = implode(',',$_POST['record_time']);
            }elseif($_POST['record_type'] == 3){//每月

                $data['record_time'] = implode(',',$_POST['record_time']);
            }

           $data['start_time'] = $_POST['start_time'];
           $data['end_time'] = $_POST['end_time'];
           $data['remind_time'] = $_POST['remind_time'];
           $data['status'] = $_POST['status'];
           $data['cate_id'] = $_POST['cate_id'];
           $data['add_time'] = time();
            $inset_id = M('Wisdom_qrcode_person')->data($data)->add();
            if($inset_id){
                $this->success('添加成功！',U('perpon_index',array('cate_id'=>$_POST['cate_id'])));
            }else{
                $this->error('添加失败');
            }
        }else{
            $house_worker = D('House_worker')->where(array('village_id'=>$this->village_id,'is_del'=>0,'status'=>1))->select();
            foreach($house_worker as $k=>&$v){
//                $user = D('User')->where(array('phone'=>$v['phone']))->find();
//                if($user){
//                   $v['uid']=$user['uid'];
//                }
            }
            $this->assign('house_worker',$house_worker);
            $this->display();
        }
    }

    public function perpon_edit()
    {
        if (!in_array(547, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if(IS_POST){
            if($_POST['start_time'] && $_POST['end_time']){
                $start_time=(int)str_replace(":","",$_POST['start_time']);
                $end_time=(int)str_replace(":","",$_POST['end_time']);
                if($start_time > $end_time){
                    $this->error('起止开始时间不可大于起止结束时间（仅限当天范围）');
                }
            }
            $data['uid'] = $_POST['uid'];
            $data['user_phone'] = $_POST['user_phone'];
            $data['record_type'] = $_POST['record_type'];
            if($_POST['record_type'] == 1){//每日
                $data['record_time'] = '';
            }elseif($_POST['record_type'] == 2){//每周
                $datas['record_time'] = '';
                M('Wisdom_qrcode_person')->where(array('id'=>$_POST['id']))->data($datas)->save();
                $data['record_time'] = implode(',',$_POST['record_time2']);
            }elseif($_POST['record_type'] == 3){//每月
                $datas['record_time'] = '';
                M('Wisdom_qrcode_person')->where(array('id'=>$_POST['id']))->data($datas)->save();
                $data['record_time'] = implode(',',$_POST['record_time3']);
            }

            $data['start_time'] = $_POST['start_time'];
            $data['end_time'] = $_POST['end_time'];
            $data['remind_time'] = $_POST['remind_time'];
            $data['status'] = $_POST['status'];
            $data['cate_id'] = $_POST['cate_id'];

            $inset_id = M('Wisdom_qrcode_person')->where(array('id'=>$_POST['id']))->data($data)->save();
            if($inset_id){
                $this->success('修改成功！',U('perpon_index',array('cate_id'=>$_POST['cate_id'])));
            }else{
                $this->error('修改失败');
            }
        }else{
            $qrcode_person = M('Wisdom_qrcode_person')->where(array('id'=>$_GET['id']))->find();
            $qrcode_person['record_time'] = explode(',',$qrcode_person['record_time']);
            $this->assign('qrcode_person',$qrcode_person);
            $house_worker = D('House_worker')->where(array('village_id'=>$this->village_id,'is_del'=>0,'status'=>1))->select();
//            foreach($house_worker as $k=>&$v){
////                $user = D('User')->where(array('phone'=>$v['phone']))->find();
////                if($user){
////                    $v['uid']=$user['uid'];
////                }
//            }
            $this->assign('house_worker',$house_worker);
            $this->display();
        }
    }

    public function perpon_del()
    {
        if (!in_array(547, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        $id =  M('Wisdom_qrcode_person')->where(array('id'=>$_GET['id']))->delete();
        if($id){

            $this->success('删除成功！');
        }else{
            $this->error('删除失败！');
        }
    }


    public function qrcode_record_index()
    {
        if (!in_array(548, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if($_GET['type'] == 1){
            $property_endtime_start = $_GET['start_time'];
            $property_endtime_end = $_GET['end_time'];
            $property_endtime_start = strtotime($property_endtime_start);
            $property_endtime_end = strtotime($property_endtime_end);

            $where['cate_id'] = $_GET['cate_id'];
            $where['village_id'] = $this->village_id;
            $where['_string'] .= " add_time between '".$property_endtime_start."' and '".$property_endtime_end."'";
            $user_list = M('Wisdom_qrcode_record_log')->where($where)->select();

            if(count($user_list) <= 0 ){
                $this->error('无数据导出！');
            }

            require_once APP_PATH . 'Lib/ORG/phpexcel/PHPExcel.php';

            $title = '123456';
            $test = array('F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z');
            $objExcel = new PHPExcel();
            $objProps = $objExcel->getProperties();
            // 设置文档基本属性
            $objProps->setCreator($title);
            $objProps->setTitle($title);
            $objProps->setSubject($title);
            $objProps->setDescription($title);

            $length = ceil(count($user_list)/1000);

            for ($i = 0; $i < intval($length); $i++) {
                $i && $objExcel->createSheet();
                $objExcel->setActiveSheetIndex($i);

                $objExcel->getActiveSheet()->setTitle('智慧二维码记录');
                $objActSheet = $objExcel->getActiveSheet();

                $objActSheet->setCellValue('A1', '二维码类别');
                $objActSheet->setCellValue('B1', '二维码名称');
                $objActSheet->setCellValue('C1', '负责人姓名');
                $objActSheet->setCellValue('D1', '负责人联系方式');
                $objActSheet->setCellValue('E1', '记录时间');

//                if (!empty($user_list)) {
//                    $index = 2;
//
//
//                    foreach ($user_list as $value) {
//                        $objActSheet->setCellValueExplicit('A' . $index, $value['cate_id']);
//                        $objActSheet->setCellValueExplicit('B' . $index, $value['qrcode_id']);
//                        $objActSheet->setCellValueExplicit('C' . $index, $value['uid']);
//                        $index++;
//                    }
//                }
                sleep(2);
                //输出
                $objWriter = new PHPExcel_Writer_Excel5($objExcel);
                ob_end_clean();
                header("Pragma: public");
                header("Expires: 0");
                header("Cache-Control:must-revalidate, post-check=0, pre-check=0");
                header("Content-Type:application/force-download");
                header("Content-Type:application/vnd.ms-execl");
                header("Content-Type:application/octet-stream");
                header("Content-Type:application/download");
                header('Content-Disposition:attachment;filename="'.$title.'_' . date("Y-m-d h:i:sa", time()) . '.xls"');
                header("Content-Transfer-Encoding:binary");
                $objWriter->save('php://output');
                exit();
            }
        }else{
            $where['village_id'] = $this->village_id;
            $add_time_start = $_GET['begin_time'];
            $add_time_end = $_GET['end_time'];
            $this->assign('begin_time', $add_time_start);
            $this->assign('end_time', $add_time_end);

            if($add_time_start && $add_time_end){

                $start_time = strtotime($add_time_start.'00:00:00');
                $end_time = strtotime($add_time_end.'23:59:59');

                $where['add_time'] = array('between',array($start_time,$end_time));
            }else if($add_time_start){
                $add_time_start = strtotime($add_time_start);
                $where['add_time'] = array('egt',$add_time_start);
            }else if($add_time_end){
                $add_time_end = strtotime($add_time_end.'23:59:59');
                $where['add_time'] = array('lt',$add_time_end);
            }

            if($find_type = $_GET['find_type'] + 0){
                switch($find_type){
                    case 1://二维码名称
                        //$where['usernum'] = $_GET['find_value'];
                        $qrcode['name'] = $_GET['find_value'];
                        $qrcode_ids = [];
                        $qrcode_list = M('wisdom_qrcode')->where($qrcode)->select();
                        foreach($qrcode_list as $k=>$v){
                            $qrcode_ids[] = $v['id'];
                        }
                        $where['qrcode_id'] = array('in',$qrcode_ids);
                        break;
                    case 2://二维码类别
                        //$where['phone'] = $_GET['find_value'];
                        $qrcode['cate_name'] = $_GET['find_value'];
                        $cate_ids = [];
                        $qrcode_cate = M('wisdom_qrcode_cate')->where($qrcode)->select();
                        foreach($qrcode_cate as $k=>$v){
                            $cate_ids[] = $v['id'];
                        }
                        $where['cate_id'] = array('in',$cate_ids);
                        break;
                    case 3://负责人姓名
                        //$where['address'] = $_GET['find_value'];
                        $worker['name'] = $_GET['find_value'];
                        $worker['village_id'] = $this->village_id;
                        $worker = D('House_worker')->where($worker)->select();
                        foreach($worker as $k=>$v){
                            $worker_ids[] = $v['wid'];
                        }
                        $where['uid'] = array('in',$worker_ids);
                        break;
                    case 4://负责人联系方式
                        //$where['address'] = $_GET['find_value'];
                        $worker['phone'] = $_GET['find_value'];
                        $worker['village_id'] = $this->village_id;
                        $worker = D('House_worker')->where($worker)->select();

                        foreach($worker as $k=>$v){
                            $worker_ids[] = $v['wid'];
                        }
                        $where['uid'] = array('in',$worker_ids);
                        break;

                    default:
                        break;
                }
            }


            $count_user = D('Wisdom_qrcode_record_log')->where($where)->count();
            import('@.ORG.merchant_page');
            $p = new Page($count_user, 15, 'page');
            $dataList = M('Wisdom_qrcode_record_log')->where($where)->order('add_time desc')->limit($p->firstRow . ',' . $p->listRows)->select();

            foreach($dataList as $k=>&$v){
                $cate = D('Wisdom_qrcode_cate')->where(array('id'=>$v['cate_id']))->find();
                if($cate){
                    $v['cate_name'] = $cate['cate_name'];
                }else{
                    $v['cate_name'] = '';
                }
                $qrcode = D('Wisdom_qrcode')->where(array('id'=>$v['qrcode_id']))->find();
                if($qrcode){
                    $v['qrcode_name'] = $qrcode['name'];
                }else{
                    $v['qrcode_name'] = '';
                }
                $worker = D('House_worker')->where(array('wid'=>$v['uid']))->find();
                if($worker){
                    $v['name']=$worker['name'];
                    $v['phone'] = $worker['phone'];
                }

            }

            $this->assign('dataList',$dataList);
            $this->assign('pagebar',$p->show());
            $this->display();
        }

    }

    public function qrcode_record_info()
    {
        if (!in_array(548, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
       $id = $_GET['id'];
        $record_log = M('Wisdom_qrcode_record_log')->where(array('id'=>$id))->find();
        if($record_log['entication_field']){
            $entication_field = unserialize($record_log['entication_field']);
            $record_log['entication_field'] = $entication_field['test'];
            foreach($record_log['entication_field'] as $k1=>&$v1){

                if($v1['record_cate_field_config']){
                    foreach($v1['record_cate_field_config'] as $kk=>&$vv){
                        if($vv['type'] == 2){
                            foreach($vv['value'] as $k3=>$v3){
                                if(strpos($v3,'http:')===false && strpos($v3,'https:')===false){
                                    $vv['image_value'][] = replace_file_domain($v3);
                                }else{
                                    $vv['image_value'][] = $v3;
                                }
                            }
                            $vv['value'] = '';
                        }
                    }
                }
            }
        }else{
            $record_log['entication_field'] = [];
        }
//        echo "<pre>";
//        var_dump($record_log['entication_field']);
        $this->assign('record_log',$record_log);
        $this->display('qrcode_record_info_test');
    }


    public function ajax_user_info(){
        $uid = $_POST['uid'];
        if(!$uid){
            echo json_encode(array('code'=>1,'msg'=>'用户不存在!'));die;
        }
        $user = D('House_worker')->where(array('wid'=>$uid))->find();
        if($user){
            echo json_encode(array('code'=>2,'msg'=>$user['phone']));die;
        }else{
            echo json_encode(array('code'=>1,'msg'=>'用户不存在!'));die;
        }
    }


    public function download_record()
    {
        if(IS_POST){


        }else{
            $wisdom_qrcode_cate = M('Wisdom_qrcode_cate')->where(array('village_id'=>$this->village_id))->select();
            $this->assign('wisdom_qrcode_cate',$wisdom_qrcode_cate);
            $this->display();
        }

    }

    public function  download_record_list(){
        set_time_limit(0);
        ini_set('memory_limit', '1024M');
        if (!in_array(548, $this->house_session['menus'])) {
            $this->error('对不起，您没有权限执行此操作');
        }
        if($_GET['find_type'] != 2){
            $this->error('请选择二维码类别进行导出条件！');
        }

//        if(empty($_GET['begin_time']) || empty($_GET['end_time'])){
//            $this->error('请选择请选择开始时间和结束时间！');
//        }
        $find_value = $_GET['find_value'];
        $qrcode_cate = M('Wisdom_qrcode_cate')->where(array('cate_name'=>$find_value,'village_id'=>$this->village_id))->find();
        if(!$qrcode_cate['id']){
            $this->error('无数据导出！');
        }

        $where['cate_id'] = $qrcode_cate['id'];
        $where['village_id'] = $this->village_id;
        $add_time_start = $_GET['begin_time'];
        $add_time_end = $_GET['end_time'];
        if($add_time_start && $add_time_end){

            $start_time = strtotime($add_time_start.'00:00:00');
            $end_time = strtotime($add_time_end.'23:59:59');

            $where['add_time'] = array('between',array($start_time,$end_time));
        }else if($add_time_start){
            $add_time_start = strtotime($add_time_start);
            $where['add_time'] = array('egt',$add_time_start);
        }else if($add_time_end){
            $add_time_end = strtotime($add_time_end.'23:59:59');
            $where['add_time'] = array('lt',$add_time_end);
        }
        $user_list = M('Wisdom_qrcode_record_log')->where($where)->order('id desc')->select();
        if(count($user_list) <= 0 ){
            $this->error('无数据导出！');
        }
        require_once APP_PATH . 'Lib/ORG/phpexcel/PHPExcel.php';
        $title = $this->village['village_name'] . '智慧二维码记录';
        $test = array('F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z','AA','AB','AC','AD','AE','AF','AG');
        $objExcel = new PHPExcel();
        $objProps = $objExcel->getProperties();
        // 设置文档基本属性
        $objProps->setCreator($title);
        $objProps->setTitle($title);
        $objProps->setSubject($title);
        $objProps->setDescription($title);

        $length = ceil(count($user_list)/1000);

        for ($i = 0; $i < $length; $i++) {
            $i && $objExcel->createSheet();
            $objExcel->setActiveSheetIndex($i);

            $objExcel->getActiveSheet()->setTitle('智慧二维码记录');
            $objActSheet = $objExcel->getActiveSheet();

            $objActSheet->setCellValue('A1', '二维码类别');
            $objActSheet->setCellValue('B1', '二维码名称');
            $objActSheet->setCellValue('C1', '负责人姓名');
            $objActSheet->setCellValue('D1', '负责人联系方式');
            $objActSheet->setCellValue('E1', '记录时间');
            foreach ($user_list as $value1) {
                if($value1['entication_field']){
                    $entication_field = unserialize($value1['entication_field']);
                    foreach($entication_field as $k3=>$v3){
                        if($v3){
                            foreach($v3 as $k4=>$v4){
                                foreach($v4['record_cate_field_config'] as $k5=>$v5){
                                    $qrcode_record_cate = M('Wisdom_qrcode_record_cate')->where(array('cate_id'=>$qrcode_cate['id']))->select();
                                    if($qrcode_record_cate){
                                        $qrcode_record_cate_data = array();
                                        foreach($qrcode_record_cate as $kk=>$vv){
                                            $qrcode_record_cate_data[] = $vv['id'];
                                        }
                                        $field_cate_data['record_cate_id'] = array('in',$qrcode_record_cate_data);
                                        $qrcode_record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where($field_cate_data)->select();
                                        foreach($qrcode_record_cate_field_config as $k8=>$v8){
                                            if(($v8['key'] == $v5['key']) && ($v8['title'] == $v5['title'])){
                                                $objActSheet->setCellValue($test[$k8].'1',$v8['title']);
                                            }

                                        }
                                    }
                                }
                            }
                        }
                    }

                }
            }


            if (!empty($user_list)) {
                $index = 2;
                $cell_list = range('A','Z');
                foreach ($cell_list as $cell) {
                    $objActSheet->getColumnDimension($cell)->setWidth(30);
                }
                foreach ($user_list as $value) {
                    $qrcode_cate = M('Wisdom_qrcode_cate')->where(array('id'=>$value['cate_id'],'village_id'=>$value['village_id']))->find();
                    if($qrcode_cate){
                        $objActSheet->setCellValueExplicit('A' . $index, $qrcode_cate['cate_name']);
                    }else{
                        $objActSheet->setCellValueExplicit('A' . $index, '');
                    }
                    $qrcode = M('Wisdom_qrcode')->where(array('id'=>$value['qrcode_id']))->find();
                    if($qrcode){
                        $objActSheet->setCellValueExplicit('B' . $index, $qrcode['name']);
                    }else{
                        $objActSheet->setCellValueExplicit('B' . $index, '');
                    }
                    $house_worker = D('House_worker')->where(array('wid'=>$value['uid']))->find();
                    if($house_worker){
                        $objActSheet->setCellValueExplicit('C' . $index, $house_worker['name']);
                        $objActSheet->setCellValueExplicit('D' . $index, $house_worker['phone']);
                    }else{
                        $objActSheet->setCellValueExplicit('C' . $index, '');
                        $objActSheet->setCellValueExplicit('D' . $index, '');
                    }
                    $objActSheet->setCellValueExplicit('E' . $index, date('Y-m-d H:i:s',$value['add_time']));
                    if($value['entication_field']){
                        $entication_field = unserialize($value['entication_field']);
                        foreach($entication_field as $k3=>$v3){
                            if($v3){
                                foreach($v3 as $k4=>$v4){
                                    foreach($v4['record_cate_field_config'] as $k5=>$v5){
                                        $qrcode_record_cate = M('Wisdom_qrcode_record_cate')->where(array('cate_id'=>$qrcode_cate['id']))->select();
                                        if($qrcode_record_cate){
                                            $qrcode_record_cate_data = array();
                                            foreach($qrcode_record_cate as $kk=>$vv){
                                                $qrcode_record_cate_data[] = $vv['id'];
                                            }
                                            $field_cate_data['record_cate_id'] = array('in',$qrcode_record_cate_data);
                                            $qrcode_record_cate_field_config = M('Wisdom_qrcode_record_cate_field_config')->where($field_cate_data)->select();
                                            foreach($qrcode_record_cate_field_config as $k8=>$v8){
                                                if(($v8['key'] == $v5['key']) && ($v8['title'] == $v5['title'])){
                                                    $objExcel->getActiveSheet()->getDefaultRowDimension()->setRowHeight(80);
                                                    if($v5['type'] == 2){
                                                        $objDrawing[$test[$k8]] = new \PHPExcel_Worksheet_Drawing();

                                                        if($v5['value'][0]){
                                                            $logo = replace_file_domain($v5['value'][0]);
                                                            //将oss上的图片先下来
                                                            $file_handle = new file_handle();
                                                            if($file_handle->check_open_oss()) {
                                                                $file_handle->download($logo);
                                                                $logo = $file_handle->get_path($logo);
                                                            }else{
                                                                $logo = $_SERVER['DOCUMENT_ROOT'].str_replace($this->config['site_url'],'',$v5['value'][0]);
                                                            }
                                                            $logo_file = ltrim($logo,'/');
                                                            if(!file_exists($logo_file)){
                                                                continue;
                                                            }
                                                            $objDrawing[$test[$k8]]->setPath('.'.$logo);
                                                            // 设置宽度高度
                                                            $objDrawing[$test[$k8]]->setHeight(80);//照片高度
                                                            $objDrawing[$test[$k8]]->setWidth(80); //照片宽度
                                                            /*设置图片要插入的单元格*/
                                                            $objDrawing[$test[$k8]]->setCoordinates($test[$k8].$index);
                                                            // 图片偏移距离
                                                            $objDrawing[$test[$k8]]->setOffsetX(12);
                                                            $objDrawing[$test[$k8]]->setOffsetY(12);
                                                            $objDrawing[$test[$k8]]->setWorksheet($objExcel->getActiveSheet());

//                                                            $objActSheet->setCellValueExplicit($test[$k8].$index, file_domain().$v5['value'][0]);
                                                        }else{
                                                            $objActSheet->setCellValueExplicit($test[$k8].$index, '');
                                                        }

                                                    }else{
                                                        $objActSheet->setCellValueExplicit($test[$k8].$index, $v5['value']);
                                                    }


                                                }

                                            }
                                        }
                                    }
                                }
                            }
                        }

                    }

                    $index++;
                }
            }
//            die;
            sleep(2);
            //输出
            $objWriter = new PHPExcel_Writer_Excel5($objExcel);
            ob_end_clean();
            header("Pragma: public");
            header("Expires: 0");
            header("Cache-Control:must-revalidate, post-check=0, pre-check=0");
            header("Content-Type:application/force-download");
            header("Content-Type:application/vnd.ms-execl");
            header("Content-Type:application/octet-stream");
            header("Content-Type:application/download");
            header('Content-Disposition:attachment;filename="'.$title.'_' . date("Y-m-d h:i:sa", time()) . '.xls"');
            header("Content-Transfer-Encoding:binary");
            $objWriter->save('php://output');

            exit();
        }
    }

    //巡检定位记录
    public function position_record_list(){
        $cate_id= intval($_GET['cate_id']);
        $name= trim($_GET['name']);
        $begin_time= trim($_GET['begin_time']);
        $end_time= trim($_GET['end_time']);
        $where=[
            'a.village_id'=>$this->village_id,
            'a.cate_id'=>$cate_id,
            'a.del_time'=>0
        ];
        if(!empty($name)){
            $where['b.name']=['like', '%'. $name .'%'];
        }
        if($begin_time && $end_time){
            $start_time=strtotime($begin_time.' 00:00:00');
            $end_time=strtotime($end_time.' 23:59:59');
            if($start_time > $end_time){
                $this->error('请重新选择，【开始时间不可大于结束时间】');
            }
            $where['a.add_time'] = array('between',array($start_time,$end_time));
        }
        $list=D('Wisdom_qrcode_cate')->get_position_record_list($where);
        $this->assign('dataList',$list['dataList']);
        $this->assign('pagebar',$list['pagebar']);
        $this->display();
    }

    //地图轨迹
    public function position_map_trail(){
        $cate_id= intval($_GET['cate_id']);
        $index_id= intval($_GET['index_id']);
        if(!$cate_id || !$index_id){
            $this->error('缺少必要参数');
        }
        $list=D('Wisdom_qrcode_cate')->get_position_record($this->village_id,$cate_id,$index_id);
        $this->assign('res',$list);
        $this->display();
    }


}