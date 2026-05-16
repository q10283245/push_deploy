CREATE TABLE IF NOT EXISTS `tp_deploy_package` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `project_id` varchar(100) NOT NULL DEFAULT '' COMMENT '项目标识',
  `env_key` varchar(50) NOT NULL DEFAULT '' COMMENT '环境标识',
  `upload_file` varchar(500) NOT NULL DEFAULT '' COMMENT '上传包文件名',
  `upload_path` varchar(500) NOT NULL DEFAULT '' COMMENT '上传包路径',
  `file_hash` char(64) NOT NULL DEFAULT '' COMMENT '文件sha256',
  `file_size` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '文件大小',
  `key_id` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '上传密钥ID',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '状态：1有效 0禁用',
  `message` varchar(1000) NOT NULL DEFAULT '' COMMENT '结果消息',
  `uid` int(11) NOT NULL DEFAULT '0' COMMENT '用户ID',
  `create_time` int(10) unsigned DEFAULT '0' COMMENT '创建时间',
  `update_time` int(10) unsigned DEFAULT '0' COMMENT '更新时间',
  `delete_time` int(10) DEFAULT '0' COMMENT '删除时间',
  PRIMARY KEY (`id`),
  KEY `idx_project_env` (`project_id`,`env_key`),
  KEY `idx_file_hash` (`file_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='部署上传包表';

ALTER TABLE `tp_deploy_release_log`
  ADD COLUMN `package_id` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '上传包ID' AFTER `id`,
  ADD KEY `idx_package_id` (`package_id`);
