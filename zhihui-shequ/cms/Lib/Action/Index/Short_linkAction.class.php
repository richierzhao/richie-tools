<?php
/*
 * 短链接
 *
 */
class Short_linkAction extends BaseAction{
    public function link(){
		$link = M('Short_link')->where(['link_id' => $_GET['link_id']])->find();
		if($link){
			redirect($link['link_url']);
		}else{
			redirect($this->config['site_url']);
		}
    }
}