<?php
class AdminModel extends Model
{
	public function v20Login($id)
	{
		$where['id'] = $id;
		$now_admin = $this->where($where)->find();
		if(empty($now_admin)){
			return false;
		}
		
		if($now_admin['status'] != 1){
			return false;
		}

		$now_admin['show_account'] = '超级管理员';
		if ($now_admin['level'] == 1) {
			if ($now_admin['area_id']) {
				$area = D('Area')->field(true)->where(array('area_id' => $now_admin['area_id']))->find();
				$now_admin['show_account'] = $area['area_name'] . '管理员';
			}
		}else if($now_admin['level'] == 2) {
			$now_admin['show_account'] = '超级管理员';
		} else {
			$now_admin['show_account'] = '普通管理员';
		}
		
		
		if(!empty($now_admin['last_ip'])){
			import('ORG.Net.IpLocation');
			$IpLocation = new IpLocation();
			$last_location = $IpLocation->getlocation($now_admin['last_ip']);
			$now_admin['last']['country'] = mb_convert_encoding($last_location['country'],'UTF-8','GBK');
			$now_admin['last']['area'] = mb_convert_encoding($last_location['area'],'UTF-8','GBK');
		}
		session('system',$now_admin);
		return true;
	}

	// 获得网站所在git分支
	public function getGitInfo(){
		$retuenArr = [];
 		if(file_exists('.git/HEAD')){
            $git_branch = str_replace('ref: refs/heads/', '', file_get_contents('.git/HEAD'));

            $git_pull = false;
            if(function_exists('shell_exec')){
                $git_pull = true;
            }
            $retuenArr['git_branch'] = $git_branch;
            $retuenArr['git_pull'] = $git_pull;
        }

        $retuenArr['磁盘剩余空间'] = round((@disk_free_space(".") / (1024 * 1024)), 2) . 'M';
        return $retuenArr;
	}
	
}
?>