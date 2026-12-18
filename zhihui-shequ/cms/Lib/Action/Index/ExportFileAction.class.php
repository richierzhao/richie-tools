<?php
class ExportFileAction extends BaseAction
{
	public function download_export_file(){
		if(empty($_SESSION['staff'])&&empty($_SESSION['merchant'])&&empty($_SESSION['system'])){
			exit;
		}
		$where['export_id']=I('id');

		$export  = M('Export_log')->where($where)->find();


		if(file_exists('./runtime/'.$export['file_name'])){
			if(IS_AJAX){
				echo json_encode(array('error_code'=>0));
			}else{

				$filename = $export['title'].'_'.$export['file_name'];

				$ua = $_SERVER['HTTP_USER_AGENT'];
				$ua = strtolower($ua);
				if(preg_match('/msie/', $ua) || preg_match('/edge/', $ua) || preg_match('/trident/', $ua)) { //判断是否为IE或Edge浏览器
					$filename = str_replace('+', '%20', urlencode($filename)); //使用urlencode对文件名进行重新编码
				}


				header('Content-Disposition: attachment; filename="'.$filename.'"');


				header("Content-type:application/vnd.ms-excel");

				readfile('./runtime/'.$export['file_name']) ;

			}
		}else{
			echo json_encode(array('error_code'=>1));
		}
		exit;
	}
}