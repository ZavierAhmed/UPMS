BEGIN
 DECLARE v_id BIGINT UNSIGNED;
 DECLARE v_code VARCHAR(64);
 DECLARE v_name VARCHAR(150);
 DECLARE v_existing BIGINT UNSIGNED DEFAULT NULL;
 DECLARE v_lock INT;
 DECLARE v_saved BOOLEAN DEFAULT FALSE;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION
 BEGIN
  IF v_saved THEN ROLLBACK TO SAVEPOINT upms_account_create; END IF;
  DROP TEMPORARY TABLE IF EXISTS upms_money_account_capability;
  RESIGNAL;
 END;
 IF @@in_transaction<>1 OR SUBSTRING_INDEX(USER(),'@',1)<>'{{runtime}}' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ACCOUNT_TRANSACTION_REQUIRED'; END IF;
 IF p_key NOT REGEXP '^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$'
  OR p_type NOT IN('CASH_HOLDER','BANK','CHEQUE_CUSTODY') OR CHAR_LENGTH(TRIM(p_name))<1 OR CHAR_LENGTH(p_name)>150 OR p_name REGEXP '[[:cntrl:]]'
 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ACCOUNT_INPUT_INVALID'; END IF;
 SELECT id INTO v_lock FROM identity_guard WHERE id=1 FOR UPDATE;
 IF NOT EXISTS(SELECT 1 FROM sessions s JOIN users u ON u.id=s.user_id JOIN user_roles r ON r.user_id=u.id
  WHERE s.token_hash=p_session AND s.user_id=p_actor AND s.revoked=0 AND s.idle_expires>UNIX_TIMESTAMP(CURRENT_TIMESTAMP(3))*1000 AND s.absolute_expires>UNIX_TIMESTAMP(CURRENT_TIMESTAMP(3))*1000
  AND u.enabled=1 AND r.role_code='administrator' AND JSON_UNQUOTE(JSON_EXTRACT(s.data,'$.authVersion'))=u.authorization_version)
 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ACCOUNT_ADMIN_REQUIRED'; END IF;
 IF NOT EXISTS(SELECT 1 FROM v1_control WHERE id=1 AND state='READY') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ACCOUNT_CUTOVER_REQUIRED'; END IF;
 SET v_name=TRIM(p_name);
 SET v_code=CONCAT('AC_',UPPER(REPLACE(p_key,'-','')));
 SET v_existing=(SELECT id FROM money_accounts WHERE code=v_code);
 IF v_existing IS NOT NULL THEN
  IF NOT EXISTS(SELECT 1 FROM money_accounts a JOIN v1_audit e ON e.reference=CONCAT('MA-CREATE:',a.id) AND e.action='money.account.created'
   WHERE a.id=v_existing AND BINARY a.name=BINARY v_name AND a.type=p_type AND e.actor_id=p_actor AND JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.key'))=p_key)
  THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ACCOUNT_REQUEST_CONFLICT'; END IF;
  SELECT CAST(v_existing AS CHAR) AS id;
 ELSE
  IF EXISTS(SELECT 1 FROM money_accounts WHERE TRIM(name)=v_name AND type=p_type) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ACCOUNT_DUPLICATE'; END IF;
  SAVEPOINT upms_account_create;
  SET v_saved=TRUE;
  SET v_id=(SELECT COALESCE(MAX(id),0)+1 FROM money_accounts);
  DROP TEMPORARY TABLE IF EXISTS upms_money_account_capability;
  CREATE TEMPORARY TABLE upms_money_account_capability(id BIGINT UNSIGNED PRIMARY KEY,code VARCHAR(64) COLLATE utf8mb4_bin,name VARCHAR(150) COLLATE utf8mb4_bin,type VARCHAR(32) COLLATE utf8mb4_bin) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4;
  INSERT INTO upms_money_account_capability VALUES(v_id,v_code,v_name,p_type);
  INSERT INTO v1_audit(actor_id,action,reference,reason,created_at) VALUES(p_actor,'money.account.created',CONCAT('MA-CREATE:',v_id),JSON_OBJECT('id',CAST(v_id AS CHAR),'code',v_code,'name',v_name,'type',p_type,'key',p_key),UTC_TIMESTAMP(6));
  INSERT INTO money_accounts(id,code,name,type) VALUES(v_id,v_code,v_name,p_type);
  DROP TEMPORARY TABLE upms_money_account_capability;
  RELEASE SAVEPOINT upms_account_create;
  SET v_saved=FALSE;
  SELECT CAST(v_id AS CHAR) AS id;
 END IF;
END
