<?php
class Config_customizationModel extends Model{
	public function get_config(){
		$config = S('system_config_customization');
		if(empty($config)){
			$_field = '`name`,`value`';
			
			$configs = $this->field($_field)->select();
			foreach($configs as $key=>$value){
				$config[$value['name']] = $value['value'];
				
			}

			S('system_config_customization',$config,120); 
		}
		return $config;
	}
}
?>