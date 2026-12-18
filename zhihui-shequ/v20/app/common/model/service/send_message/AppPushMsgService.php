<?php


namespace app\common\model\service\send_message;


use app\common\model\db\AppapiAppLoginLog;
use app\common\model\service\plan\PlanMsgService;
use message\Jpush;

class AppPushMsgService
{
    public function send($order, $type)
    {
        //计划任务发送排序
        $sendSort = 10;
        $sendStatus = 0;
        $where=array(
            'uid' => $order['uid'],
            'client'=>['neq',0],
            'device_id'=>['neq','packapp']
        );
        $login_log=(new AppapiAppLoginLog())->getOne($where,true,"create_time DESC");
        if (empty($login_log)) return false;
        $login_log=$login_log->toArray();
        $client = $login_log['client'];
        if ($client == 1) {
            $device_id = str_replace('-', '', $login_log['device_id']);
            $audience = array('tag' => array($device_id));
        } else {
            $audience = array('tag' => array($login_log['device_id']));
        }
        $notification = $message = '';
        $jpush = new Jpush();
        switch ($type) {
            case 'seckill_remind':
                $extra = array('pigcms_tag' => 'limit', 'tag_desc' => "秒杀活动即将开启", 'url' => cfg('site_url') . '/packapp/plat/pages/shopmall_third/commodity_details?goods_id=' . $order['goods_id']);
                $title =  L_('开抢提醒');
                $msg =  L_('您关注的限时秒杀即将开始，更多信息请查看详情！');
                $notification = $jpush->createBody(3, $title, $msg, $extra);
                $message = $jpush->createMsg($title, $msg, $extra);
                break;
        }

        $columns = array();
        $columns['platform'] = $client == 1 ? array('ios') : array('android');
        $columns['audience'] = $audience;
        $columns['notification'] = $notification;
        $columns['message'] = $message;
        $columns['from'] = $type;
        $msg_content = [
            'type' => '4',
            'content' => [$columns],
            'sort' => intval($sendSort),
            'status' => $sendStatus
        ];
        $task_id = (new PlanMsgService())->addTask($msg_content);
        return $task_id;
    }
}