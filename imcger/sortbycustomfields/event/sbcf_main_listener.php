<?php
/**
 * Sort by custom fields
 * An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2025, Thorsten Ahlers
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace imcger\sortbycustomfields\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class sbcf_main_listener implements EventSubscriberInterface
{
	protected int	 $total_users;
	protected string $sortby;
	protected string $sort_dir;
	protected string $first_char;
	protected string $sql_select;
	protected string $sql_where;

	public function __construct
	(
		protected \phpbb\pagination $pagination,
		protected \phpbb\db\driver\driver_interface $db,
		protected \phpbb\config\config $config,
		protected \phpbb\profilefields\manager $pf_manager,
		protected \phpbb\template\template $template,
		protected \phpbb\request\request $request,
		protected \phpbb\auth\auth $auth,
		protected string $root_path,
		protected string $php_ext,
	)
	{
		$this->total_users	= 0;
		$this->mode			= $this->request->variable('mode', '');
		$this->sortby		= htmlspecialchars_decode($this->request->variable('sk', ''), ENT_COMPAT);
		$this->sort_dir		= $this->request->variable('sd', 'a');
	}

	public static function getSubscribedEvents(): array
	{
		return [
			'core.memberlist_modify_sort_pagination_params' => 'memberlist_modify_sort_pagination_params',
			'core.memberlist_modify_sql_query_data'			=> 'memberlist_modify_sql_query_data',
			'core.memberlist_modify_memberrow_sql'			=> 'memberlist_modify_memberrow_sql',
			'core.memberlist_modify_template_vars'			=> 'memberlist_modify_template_vars',
		];
	}

	public function memberlist_modify_sort_pagination_params(object $event): void
	{
		$this->total_users = $event['total_users'];

		$params	  = $event['params'];
		$params[] = "sk=" . urlencode($this->sortby);
		$event['params'] = $params;
	}

	public function memberlist_modify_sql_query_data(object $event): void
	{
		$this->sql_select	  = $event['sql_select'];
		$this->sql_where	  = $event['sql_where'];
	}

	public function memberlist_modify_memberrow_sql(object $event): void
	{
		$cpf_rows	 = $this->pf_manager->generate_profile_fields_template_headlines('field_show_on_ml');
		$sort_params = array_column($cpf_rows, 'PROFILE_FIELD_IDENT');

		if (in_array($this->sortby, $sort_params) && $this->total_users > 0)
		{
			$start		= max(0, $this->request->variable('start', 0));
			$start		= $this->pagination->validate_start($start, $this->config['topics_per_page'], $this->total_users);
			$sortby		= $this->db->sql_escape(strtolower('pf_' . $this->sortby));
			$sort_dir	= ($this->sort_dir == 'a') ? 'ASC' : 'DESC';
			$user_types	= [USER_NORMAL, USER_FOUNDER];

			if ($this->auth->acl_get('a_user'))
			{
				$user_types[] = USER_INACTIVE;
			}

			// Do not list empty fields from this table at the beginning or end of the list
			$not_empty = ($this->db->get_sql_layer() == 'oracle') ? 'pf.' . $sortby . ' IS NOT NULL' : 'pf.' . $sortby . " <> ''";

			$sql_array = [
				'SELECT'    => 'u.user_id, u.username_clean, pf.' . $sortby . $this->sql_select,
				'FROM'      => [USERS_TABLE => 'u'],
				'LEFT_JOIN' => [
					[
						'FROM' => [PROFILE_FIELDS_DATA_TABLE => 'pf', ],
						'ON'   => 'u.user_id = pf.user_id AND ' . $not_empty,
					],
				],
				'WHERE'     => $this->db->sql_in_set('u.user_type', $user_types) . $this->sql_where,
				'ORDER_BY'  => 'pf.' . $sortby . ' ' . $sort_dir . ', u.username_clean ASC',
			];

			$sql    = $this->db->sql_build_query('SELECT', $sql_array);
			$result = $this->db->sql_query_limit($sql, $this->config['topics_per_page'], $start);

			$rowset = $this->db->sql_fetchrowset($result);
			$this->db->sql_freeresult($result);

			$user_list = array_map('intval', array_column($rowset, 'user_id'));

			if (!count($user_list))
			{
				return;
			}

			$sql_array = [
				'SELECT'	=> 'u.*',
				'FROM'		=> [
					USERS_TABLE => 'u'
				],
				'WHERE' 	=> $this->db->sql_in_set('u.user_id', $user_list),
			];

			$event['sql_array'] = $sql_array;
			$event['user_list'] = $user_list;
		}
	}

	public function memberlist_modify_template_vars(object $event): void
	{
		// Set custom profile fields
		if ($this->config['load_cpf_memberlist'])
		{
			$custom_fields = [];
			$sort_options  = $event['template_vars']['S_MODE_SELECT'];
			$this->template->destroy_block_vars('custom_fields');
			$params = $this->get_url_params();

			$cpf_rows = $this->pf_manager->generate_profile_fields_template_headlines('field_show_on_ml');
			foreach ($cpf_rows as $cpf)
			{
				$selected = ($this->sortby == $cpf['PROFILE_FIELD_IDENT']) ? ' selected' : '';
				$sort_options .= '<option value="' . $cpf['PROFILE_FIELD_IDENT'] . '"' . $selected . '>' . $cpf['PROFILE_FIELD_NAME'] . '</option>';

				$params['sd'] = (($this->sortby == $cpf['PROFILE_FIELD_IDENT'] && $this->sort_dir == 'a') ? 'd' : 'a');
				$params['sk'] = urlencode($cpf['PROFILE_FIELD_IDENT']);

				$cpf['PROFILE_FIELD_NAME'] = '<a href="' . append_sid($this->root_path . 'memberlist.' . $this->php_ext, $params) . '">' . $cpf["PROFILE_FIELD_NAME"] . '</a>';
				$this->template->assign_block_vars('custom_fields', $cpf);
			}

			$this->template->assign_vars([
				'S_SORT_OPTIONS' => $sort_options,
			]);
		}
	}

	protected function get_url_params(): array
	{
		$params = $sort_params = [];
		$param_keys = $this->request->variable_names();

		foreach ($param_keys as $key)
		{
			if ($this->request->variable($key, '') == '')
			{
				continue;
			}

			$params[urlencode(htmlspecialchars_decode($key, ENT_COMPAT))] = urlencode(htmlspecialchars_decode($this->request->variable($key, ''), ENT_COMPAT));
		}

		return $params;
	}
}
