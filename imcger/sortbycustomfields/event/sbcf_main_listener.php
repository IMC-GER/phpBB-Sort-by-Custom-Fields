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
		$this->sortby		= htmlspecialchars_decode($this->request->variable('sk', ''), ENT_COMPAT);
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

	/**
	 * Get sql query data
	 */
	public function memberlist_modify_sql_query_data(object $event): void
	{
		$this->sql_select	= $event['sql_select'];
		$this->sql_where	= $event['sql_where'];
		$this->order_by		= $event['order_by'];
		$this->sort_dir		= $event['sort_dir'];
	}

	/**
	 * Determine the total number of user
	 * and set the pagination parameters
	 */
	public function memberlist_modify_sort_pagination_params(object $event): void
	{
		$this->total_users = $event['total_users'];

		$params	  = $event['params'];
		$params[] = "sk=" . urlencode($this->sortby);

		$cpf_rows = $this->pf_manager->generate_profile_fields_template_headlines('field_show_on_ml');
		foreach ($cpf_rows as $cpf)
		{
			$params[] = urlencode($cpf['PROFILE_FIELD_IDENT']) . '=' . urlencode(htmlspecialchars_decode($this->request->variable($cpf['PROFILE_FIELD_IDENT'], ''), ENT_COMPAT));
		}

		$event['params'] = $params;

		$sql_array = $this->build_sql_query($this->sql_select, $this->sql_where, $this->order_by, $this->sort_dir);

		$sql_array['SELECT'] = 'COUNT(u.user_id) AS total_users';
		unset($sql_array['ORDER_BY']);

		$sql    = $this->db->sql_build_query('SELECT', $sql_array);
		$result = $this->db->sql_query($sql);
		$this->total_users = (int) $this->db->sql_fetchfield('total_users');
		$this->db->sql_freeresult($result);

		$event['total_users'] = $this->total_users;
	}

	/**
	 * Determine the list of user and set the sql array to build the memberlist
	 */
	public function memberlist_modify_memberrow_sql(object $event): void
	{
		$start		= max(0, $this->request->variable('start', 0));
		$start		= $this->pagination->validate_start($start, $this->config['topics_per_page'], $this->total_users);
		$sql_array	= $this->build_sql_query($this->sql_select, $this->sql_where, $this->order_by, $this->sort_dir);

		$sql    = $this->db->sql_build_query('SELECT', $sql_array);
		$result = $this->db->sql_query_limit($sql, $this->config['topics_per_page'], $start);

		$rowset = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$user_list = array_map('intval', array_column($rowset, 'user_id'));

		if (!count($user_list))
		{
			$event['user_list'] = [];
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

	/**
	 * Set template vars and build options list for sort_by select box.
	 */
	public function memberlist_modify_template_vars(object $event): void
	{
		// Set custom profile fields
		if ($this->config['load_cpf_memberlist'])
		{
			$sort_options  = $event['template_vars']['S_MODE_SELECT'];

			$cpf_rows = $this->pf_manager->generate_profile_fields_template_headlines('field_show_on_ml');
			foreach ($cpf_rows as $cpf)
			{
				$selected = ($this->sortby == $cpf['PROFILE_FIELD_IDENT']) ? ' selected' : '';
				$sort_options .= '<option value="' . $cpf['PROFILE_FIELD_IDENT'] . '"' . $selected . '>' . $cpf['PROFILE_FIELD_NAME'] . '</option>';
			}

			$cpf_search_fields = $this->generate_profile_fields_template_search_fields($cpf_rows);
			$this->generate_profile_fields_template_custom_fields($cpf_rows);

			$this->template->assign_vars([
				'S_SORT_OPTIONS'		 => $sort_options,
				'sbcf_cpf_search_fields' => $cpf_search_fields,
			]);
		}
	}

	/**
	 * Build the SQL query to identify users
	 * based on the user custom fields
	 */
	protected function build_sql_query(string $sql_select, string $sql_where, string $order_by, string $sort_dir): array
	{
		$sortby_field = '';
		$not_empty	  = '';

		$sort_dir	 = ($this->request->variable('sd', 'a') == 'a') ? 'ASC' : 'DESC';
		$cpf_rows	 = $this->pf_manager->generate_profile_fields_template_headlines('field_show_on_ml');
		$sort_params = array_column($cpf_rows, 'PROFILE_FIELD_IDENT');
		$sortby		 = htmlspecialchars_decode($this->request->variable('sk', ''), ENT_COMPAT);

		if (in_array($sortby, $sort_params))
		{
			$sortby_field = 'pf.' . $this->db->sql_escape(strtolower('pf_' . $sortby));
			$order_by	  = 'LOWER(' . $sortby_field . ') ' . $sort_dir . ', u.username_clean ASC';

			// Do not list empty fields from this table at the beginning or end of the list
			switch ($this->db->get_sql_layer())
			{
				case 'oracle':
					$not_empty = ' AND dbms_lob.getlength(' . $sortby_field . ') > 0';
				break;

				case 'mssql_odbc':
				case 'mssqlnative':
					$not_empty = ' AND DATALENGTH(' . $sortby_field . ') > 0';
				break;

				default:
					$not_empty = ' AND ' . $sortby_field . ' IS NOT NULL AND ' . $sortby_field . " <> ''";
				break;
			}
		}

		$user_types	= [USER_NORMAL, USER_FOUNDER];

		if ($this->auth->acl_get('a_user'))
		{
			$user_types[] = USER_INACTIVE;
		}

		$search_fields = array_column($cpf_rows, 'PROFILE_FIELD_IDENT');

		foreach ($search_fields as $field)
		{
			$search_term = $this->db->sql_escape($this->request->variable($field, '', true));

			// Do not list empty fields from this table at the beginning or end of the list
			switch ($this->db->get_sql_layer())
			{
				case 'oracle':
					$not_empty_field = ' AND dbms_lob.getlength(pfs.pf_' . $field . ') > 0';
				break;

				case 'mssql_odbc':
				case 'mssqlnative':
					$not_empty_field = ' AND DATALENGTH(pfs.pf_' . $field . ') > 0';
				break;

				default:
					$not_empty_field = ' AND pfs.pf_' . $field . ' IS NOT NULL AND pfs.pf_' . $field . " <> ''";
				break;
			}

			$sql_where .= ($search_term) ? ' AND LOWER(pfs.pf_' . $field . ') ' . $this->db->sql_like_expression(str_replace('*', $this->db->get_any_char(), utf8_clean_string(strtolower($search_term)))) . $not_empty_field : '';
		}

		$sql_array = [
			'SELECT'    => 'u.user_id, u.username_clean' . (($sortby_field) ? (', ' . $sortby_field) : '') . $sql_select,
			'FROM'      => [USERS_TABLE => 'u'],
			'WHERE'     => $this->db->sql_in_set('u.user_type', $user_types) . $sql_where,
			'ORDER_BY'  => $order_by,
		];

		if (!empty($sortby_field))
		{
			$sql_array['LEFT_JOIN'][] = [
				'FROM' => [PROFILE_FIELDS_DATA_TABLE => 'pf', ],
				'ON'   => 'u.user_id = pf.user_id' . $not_empty,
			];
		}

		if (str_contains($sql_where, 'pfs.'))
		{
			$sql_array['LEFT_JOIN'][] = [
				'FROM' => [PROFILE_FIELDS_DATA_TABLE => 'pfs', ],
				'ON'   => 'u.user_id = pfs.user_id',
			];
		}

		if (str_contains($sql_where, 'ug.'))
		{
			$sql_array['LEFT_JOIN'][] = [
				'FROM' => [USER_GROUP_TABLE => 'ug', ],
				'ON'   => 'u.user_id = ug.user_id',
			];
		}

		return $sql_array;
	}

	/**
	 * Adds a link to the heading of the custom profile field to sort the list
	 */
	protected function generate_profile_fields_template_custom_fields(array $cpf_rows): void
	{
		$this->template->destroy_block_vars('custom_fields');
		$params = $this->get_url_params();

		foreach ($cpf_rows as $cpf)
		{
				$params['sd'] = (($this->sortby == $cpf['PROFILE_FIELD_IDENT'] && $this->sort_dir == 'a') ? 'd' : 'a');
				$params['sk'] = urlencode($cpf['PROFILE_FIELD_IDENT']);

				$cpf['PROFILE_FIELD_NAME'] = '<a href="' . append_sid($this->root_path . 'memberlist.' . $this->php_ext, $params) . '">' . $cpf["PROFILE_FIELD_NAME"] . '</a>';
				$this->template->assign_block_vars('custom_fields', $cpf);
		}
	}

	/**
	 * Define template variables to create text input fields in the search form
	 */
	protected function generate_profile_fields_template_search_fields(array $cpf_rows): array
	{
		$cpf_search_fields = [];

		foreach ($cpf_rows as $cpf)
		{
			$cpf_search_fields[] = [
				'PROFILE_FIELD_IDENT' => $cpf['PROFILE_FIELD_IDENT'],
				'PROFILE_FIELD_TYPE'  => $cpf['PROFILE_FIELD_TYPE'],
				'PROFILE_FIELD_NAME'  => $cpf['PROFILE_FIELD_NAME'],
				'PROFILE_FIELD_VALUE' => htmlspecialchars_decode($this->request->variable($cpf['PROFILE_FIELD_IDENT'], ''), ENT_COMPAT),
			];
		}

		return $cpf_search_fields;
	}

	/**
	 * Retrieving the requested variables
	 */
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
