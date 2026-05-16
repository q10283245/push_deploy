CREATE TABLE IF NOT EXISTS `tp_deploy_project_key` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_key` varchar(100) NOT NULL DEFAULT '' COMMENT '项目 key',
  `key_name` varchar(100) NOT NULL DEFAULT '' COMMENT '密钥名称',
  `public_key` text NOT NULL COMMENT 'PEM 公钥',
  `fingerprint` varchar(40) NOT NULL DEFAULT '' COMMENT '公钥指纹 sha1',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '1启用 0禁用',
  `last_used_at` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '最近使用时间',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注',
  `uid` int(11) NOT NULL DEFAULT '0' COMMENT '所属用户',
  `create_time` int(10) unsigned NOT NULL DEFAULT '0',
  `update_time` int(10) unsigned NOT NULL DEFAULT '0',
  `delete_time` int(10) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_project_key_name` (`project_key`,`key_name`),
  KEY `idx_project_key` (`project_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='项目上传公钥';

CREATE TABLE IF NOT EXISTS `tp_deploy_upload_nonce` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_key` varchar(100) NOT NULL DEFAULT '' COMMENT '项目 key',
  `nonce` varchar(100) NOT NULL DEFAULT '' COMMENT '随机串',
  `expire_at` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '过期时间',
  `create_time` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_project_nonce` (`project_key`,`nonce`),
  KEY `idx_expire_at` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='上传签名防重放 nonce';

CREATE TABLE IF NOT EXISTS `tp_deploy_upload_token` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(100) NOT NULL DEFAULT '' COMMENT '一次性上传 token',
  `project_key` varchar(100) NOT NULL DEFAULT '' COMMENT '项目 key',
  `env_key` varchar(50) NOT NULL DEFAULT '' COMMENT '环境标识',
  `key_id` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '命中的公钥 id',
  `file_name` varchar(255) NOT NULL DEFAULT '' COMMENT '文件名',
  `file_hash` varchar(64) NOT NULL DEFAULT '' COMMENT 'sha256',
  `file_size` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '文件大小',
  `expire_at` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '过期时间',
  `used` tinyint(4) NOT NULL DEFAULT '0' COMMENT '是否已使用',
  `status` tinyint(4) NOT NULL DEFAULT '0' COMMENT '0待上传 1已上传 2已失效',
  `apply_ip` varchar(64) NOT NULL DEFAULT '' COMMENT '申请IP',
  `upload_ip` varchar(64) NOT NULL DEFAULT '' COMMENT '上传IP',
  `used_at` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '使用时间',
  `create_time` int(10) unsigned NOT NULL DEFAULT '0',
  `update_time` int(10) unsigned NOT NULL DEFAULT '0',
  `delete_time` int(10) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token` (`token`),
  KEY `idx_project_env` (`project_key`,`env_key`),
  KEY `idx_expire_at` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='项目上传令牌';

ALTER TABLE `tp_deploy_project_env`
  ADD COLUMN `auto_release` tinyint(4) NOT NULL DEFAULT '0' COMMENT '是否自动发布：1是0否' AFTER `backup_keep_count`;
