ALTER TABLE `tp_deploy_project_env`
  ADD COLUMN `pre_deploy_command` text NULL COMMENT '部署前命令' AFTER `backup_keep_count`,
  ADD COLUMN `post_deploy_command` text NULL COMMENT '部署后命令' AFTER `pre_deploy_command`;

ALTER TABLE `tp_deploy_release_log`
  ADD COLUMN `deploy_log` longtext NULL COMMENT '部署执行日志' AFTER `message`,
  ADD COLUMN `deploy_start_time` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '部署开始时间' AFTER `deploy_log`,
  ADD COLUMN `deploy_end_time` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '部署结束时间' AFTER `deploy_start_time`;
