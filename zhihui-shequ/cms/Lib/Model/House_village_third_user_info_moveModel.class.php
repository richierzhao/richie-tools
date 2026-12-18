<?php


class House_village_third_user_info_moveModel extends Model{
    public function userDataProvincialToMunicipal($village_id,$isThirdRYID=true, $third_config=[]) {
        if (!$third_config) {
            $where = [
                'type' => 'chinapopin_sichuan',
                'village_id' => $village_id,
            ];
            $third_config = M('House_village_third_config')->where($where)->find();
        }
        if (empty($third_config)) {
            fdump_api(['未配置配置项>'.__LINE__,$village_id],'third/errUserDataProvincialToMunicipalLog',true);
            return true;
        }
        set_time_limit(0);
        ini_set('memory_limit', '1024M');
        $db_house_village_third_user_info = M('House_village_third_user_info');
        $provincialStandardAddress = isset($third_config['provincialStandardAddress'])&&$third_config['provincialStandardAddress']?trim($third_config['provincialStandardAddress']):'';
        $judgeStandardAddress = isset($third_config['judgeStandardAddress'])&&$third_config['judgeStandardAddress']?trim($third_config['judgeStandardAddress']):'';
        if (!$provincialStandardAddress) {
            // 人员类型，01 住户，02 租户，03 物业人员，04 服务人员， 05 来访人员
            $whereAddress = [];
            $whereAddress['type'] = ['in', ['03','04']];
            $whereAddress['village_id'] = $village_id;
            $provincialStandardAddress = $db_house_village_third_user_info->where($whereAddress)->order('third_user_id DESC')->getField('third_jzd_dzxz');
        }
        // 省级数据迁移市级
        if ($isThirdRYID) {
            $where = [
                'village_id' => $village_id,
                'third_type' => 'chinapopin_sichuan',
                'img_url' => ['neq', ''],
                'ownerId' => ['eq', ''],
                'check_status' => 1,
            ];
        } else {
            $where = [
                'village_id' => $village_id,
                'third_type' => 'chinapopin_sichuan',
                'img_url' => ['neq', ''],
                'ywlsh' => ['neq', ''],
                'ownerId' => ['eq', ''],
                'check_status' => 1,
            ];
        }
        if ($judgeStandardAddress) {
            $where['third_jzd_dzxz'] = ['like', '%' . $judgeStandardAddress . '%'];
        }
        $msg = $db_house_village_third_user_info->where($where)->order('third_user_id DESC')->select();
        $zip_file_name = $provincialStandardAddress. '.zip';
        $txt_file_name = $provincialStandardAddress. '.txt';
        if (!empty($msg)) {
            $file_path = rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/runtime/third/move_file/'.$village_id.'/'.$provincialStandardAddress.'/';
            $downBaseUrl = C('config.site_url') . '/runtime/third/move_file/'.$village_id.'/'.$provincialStandardAddress.'/';
            $txt_file_name_path = $file_path . $txt_file_name;
            $dirName = dirname($txt_file_name_path);
            if(!file_exists($dirName)){
                mkdir($dirName,0777,true);
            }
            $txtData = [];
            $isFileHandle = false;
            $file_handle = new file_handle();
            if($file_handle->check_open_oss()) {
                $isFileHandle = true;
            }
            foreach ($msg as $item) {
                $address_arr = explode('号', $item['third_jzd_dzxz']);
                $address = array_pop($address_arr);
                if (!$address) {
                    $address = array_pop($address_arr);
                }
                if (!empty($address_arr) && $address) {
                    $third_jzd_dzxz = $provincialStandardAddress . $address;
                } else {
                    $third_jzd_dzxz = $item['third_jzd_dzxz'];
                }
                if ($isThirdRYID&&!$item['ywlsh']&&$item['third_ryid']) {
                    $data_desc = [
                        'RYID' => strtolower($item['third_ryid']),
                        'XM' => $item['third_xm'],
                        'ZJHM' => $item['third_zjhm'],
                        'JZD_DZXZ' => $third_jzd_dzxz,
                        'ID' => $item['third_user_id'],
                    ];
                } elseif ($item['ywlsh']) {
                    $data_desc = [
                        'RYID' => $item['ywlsh'],
                        'XM' => $item['third_xm'],
                        'ZJHM' => $item['third_zjhm'],
                        'PHONE' => $item['phone'],
                        'TYPE' => $item['type'],
                        'JZD_DZXZ' => $third_jzd_dzxz,
                        'ID' => $item['third_user_id'],
                    ];
                } else {
                    continue;
                }
                $txtData[] = $data_desc;
                $img_filename = replace_file_domain($item['img_url']);
                $fileExistJudge = true;
                if ($isFileHandle && !$file_handle->file_exists($img_filename)) {
                    $fileExistJudge = false;
                } elseif (!file_exists('.'.$item['img_url'])) {
                    $fileExistJudge = false;
                }
                if (!$fileExistJudge && $item['photo']) {
                    $photo = str_replace('data:image/jpeg;base64,','',$item['photo']);
                    $img_url = $this->base64_to_img($photo, 'houseThird');
                    $img_filename = replace_file_domain($img_url);
                }
                $new_file = $file_path.$data_desc['RYID'].'.jpg';
                copy($img_filename,$new_file);
            }
            $txtDataJson = json_encode($txtData,JSON_UNESCAPED_UNICODE);
            file_put_contents($txt_file_name_path,$txtDataJson);
            $zipPath = rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/runtime/third/images_zip/';//压缩文件保存目录
            $path = rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/runtime/third/move_file/'.$village_id.'/';
            $this->zipFile($path, $zipPath,$zip_file_name, $provincialStandardAddress);
            return [
                'txt_url' => $downBaseUrl.$txt_file_name,
                'zip_url' => C('config.site_url') . '/runtime/third/images_zip/'.$zip_file_name
            ];
        }
    }

    private function base64_to_img($base_img, $path='face_log') {
        $rand_num = date('Ymd');// 换成日期存储
        $up_dir = "./upload/{$path}/".$rand_num.'/';
        if (!is_dir($up_dir)) {
            mkdir($up_dir, 0777, true);
        }
        if ($base_img) {
            $type = 'jpg';
            $new_file = $up_dir . date('YmdHis_') . uniqid() . '.' . $type;
            if(file_put_contents($new_file, base64_decode($base_img))){
                //判断是否需要上传至云存储
                $file_handle = new file_handle();
                $file_handle->upload($new_file);
                $img_path = trim($new_file,'.');
                return $img_path;
            }else{
                return false;
            }
        } else {
            return false;
        }
    }

    public function zipFile($path, $zipPath, $zipPathName, $zipParentPathName){
        !is_dir($zipPath) ? mkdir($zipPath, 0755, true) : '';
        $zip = new ZipArchive();
        $dir_list = scandir($path);
        if (empty($dir_list)) {
            return false;
        }
        foreach ($dir_list as $dir_name) {
            if ($dir_name == '.' || $dir_name == '..') {
                continue;
            }
            $dir_path = $path . $dir_name; //待压缩目录
            if (!is_dir($dir_path)) {
                continue;
            }
            $zipFile = $zipPath . $zipPathName; //压缩包名称
            $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $file_list = scandir($dir_path); //文件名
            foreach ($file_list as $file_name) {
                if ($file_name == '.' || $file_name == '..') {
                    continue;
                }
                $zip->addFile($dir_path . '/' . $file_name, $zipParentPathName.'/'.$file_name); //第二个参数使压缩文件名为待压缩文件原名(否则压缩包里会有多级目录)
            }
            $zip->close();
        }
    }
}