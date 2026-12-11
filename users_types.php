<?
// USER TYPES-------------------------------------------------------------------
                $user_options = "";
                if ($branch_key == 'CORP')
                {
                $user_options = $user_options . "<option value='1'>CORPORATE ADMIN</option>";
                $user_options = $user_options . "<option value='2'>CORPORATE MANAGER</option>";
                }


                function nivel_txt($nivel)
                {
                        switch ($nivel)
                        {
                                case 0:
                                $nivel_txt = 'SYSTEM';
                                break;

                                case 1:                                
                                        $nivel_txt = 'CORPORATE ADMIN';                                break;

                                case 2:
                                $nivel_txt = 'CORPORATE MANAGER';
                                break;


                        }
                        return $nivel_txt;
                }
?>
