<?php

	use app\task\EveryFiveMinuteSysTask;
	use app\task\NoticeWxHouseTask;

	return [
    'tasks' => [
		NoticeWxHouseTask::class,
	    EveryFiveMinuteSysTask::class,
    ]
];