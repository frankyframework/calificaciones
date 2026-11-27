<?php

function _calificaciones($txt)
{
    return dgettext("calificaciones",$txt);
}

function getFrmCalificacion($seccion,$tabla,$id)
{
    if(getCoreConfig($seccion.'/calificaciones/enabled') == 0)
    {
        return '';
    }
    global $MyMetatag;
    global $MySession;
    global $MyRequest;
    global $MyFrankyMonster;
    $uiCommand = $MyFrankyMonster->getUiCommand($MyFrankyMonster->MySeccion());
  
    if (is_array($uiCommand[3])) {
        if (!in_array('jquery-validate',$uiCommand[3])) 
        {
            $MyMetatag->setJs("/jquery/jquery-validate/js/jquery.validate.min.js");
            $MyMetatag->setCss("/jquery/jquery-validate/css/validate.css");
        }     
    }
    else{
        $MyMetatag->setJs("/jquery/jquery-validate/js/jquery.validate.min.js");
        $MyMetatag->setCss("/jquery/jquery-validate/css/validate.css");
    }
    $CalificacionesForm = new \Calificaciones\Form\CalificacionesForm('frmreview');
    $Tokenizer = new Franky\Haxor\Tokenizer;

    $CalificacionesForm->setAtributoInput('callback','value',$Tokenizer->token("calificaciones", $MyRequest->getURI()));
    $CalificacionesForm->setAtributoInput('seccion','value',$Tokenizer->token("calificaciones", $tabla));
    $CalificacionesForm->setAtributoInput('seccion_config','value',$Tokenizer->token("calificaciones", $seccion));
    $CalificacionesForm->setAtributoInput('id_item','value',$Tokenizer->token("calificaciones", $id));
    $MyMetatag->setJs("/plugins/calificacion/rating.js");
    $MyMetatag->setCss("/plugins/calificacion/rating.css"); 
    
    return render(PROJECT_DIR.'/modulos/calificaciones/diseno/frm.calificaciones.phtml',
    [
        'MySession' => $MySession,
        'CalificacionesForm' => $CalificacionesForm,
        'seccion' => $seccion

    ]);   
}

/** Devuelve un lote de opiniones aprobadas y el resumen general del registro. */
function calificaciones_getPaginaComentarios($seccion, $tabla, $id, $pagina = 1)
{
    // Limitar los identificadores permitidos antes de usarlos como nombres de tabla.
    $tablas_item = [
        'catalog' => ['tabla' => 'catalog_products', 'campo' => 'name', 'id' => 'id'],
        'blog' => ['tabla' => 'blog', 'campo' => 'titulo', 'id' => 'id']
    ];
    if (!isset($tablas_item[$seccion]) || $tablas_item[$seccion]['tabla'] !== $tabla || !is_numeric($id) || (int) $id < 1) {
        return ['comentarios' => [], 'total' => 0, 'promedio' => null, 'hay_mas' => false];
    }

    $por_pagina = (int) getCoreConfig($seccion.'/calificaciones/comentarios-por-pagina');
    if ($por_pagina < 1) {
        $por_pagina = 10;
    }
    $por_pagina = min($por_pagina, 100);

    $model = new \Calificaciones\model\CalificacionesModel();
    $model->setTablaItem($tabla);
    $model->setCampoItem($tablas_item[$seccion]['campo']);
    $model->setCampoItemId($tablas_item[$seccion]['id']);
    $model->setPage(max(1, (int) $pagina));
    $model->setTampag($por_pagina);
    $model->setOrdensql('calificaciones_calificaciones.createdAt DESC');
    $model->getFullData([
        'tabla' => $tabla,
        'id_item' => (int) $id,
        'aprovado' => 1,
        'status' => 1
    ]);

    $comentarios = [];
    while ($registro = $model->getRows()) {
        $comentarios[] = $registro;
    }

    $promedio = null;
    $generales = new \Calificaciones\model\CalificacionesgeneralesModel();
    if ($generales->getData(['tabla' => $tabla, 'id_item' => (int) $id]) == REGISTRO_SUCCESS) {
        $resumen = $generales->getRows();
        if (isset($resumen['calificacion']) && is_numeric($resumen['calificacion']) && $resumen['calificacion'] > 0) {
            $promedio = (float) $resumen['calificacion'];
        }
    }

    $total = (int) $model->getTotal();
    return [
        'comentarios' => $comentarios,
        'total' => $total,
        'promedio' => $promedio,
        'pagina' => max(1, (int) $pagina),
        'por_pagina' => $por_pagina,
        'hay_mas' => max(1, (int) $pagina) * $por_pagina < $total
    ];
}

/** Renderiza el primer lote y activa la carga progresiva cuando hace falta. */
function getListaCalificaciones($seccion, $tabla, $id)
{
    if (getCoreConfig($seccion.'/calificaciones/enabled') != 1) {
        return '';
    }

    global $MyMetatag;
    $MyMetatag->setCss('/static/'.getCoreConfig('base/debug/cacheversion').'/calificaciones/web/css/calificaciones.css');
    $pagina = calificaciones_getPaginaComentarios($seccion, $tabla, $id, 1);
    if ($pagina['total'] > $pagina['por_pagina']) {
        $MyMetatag->setJs('/static/'.getCoreConfig('base/debug/cacheversion').'/calificaciones/web/js/comentarios.js');
    }

    return render(PROJECT_DIR.'/modulos/calificaciones/diseno/comentarios.phtml', [
        'comentarios' => $pagina['comentarios'],
        'total' => $pagina['total'],
        'promedio' => $pagina['promedio'],
        'seccion' => $seccion,
        'tabla' => $tabla,
        'id_item' => (int) $id,
        'hay_mas' => $pagina['hay_mas'],
        'pagina_siguiente' => 2
    ]);
}


function calificaciones_completarTareas()
{
    global $MySession;
    global $MyRequest;
    global $MyFlashMessage;
    global $MyMessageAlert;
    $eventos_pendientes = $MySession->GetVar('calificaciones_eventos_pendientes');


    if(isset($eventos_pendientes['calificaciones']))
    {
        $seccion_config = $eventos_pendientes['seccion_config'];
        $CalificacionesModel = new \Calificaciones\model\CalificacionesModel();
        $CalificacionesgeneralesModel =  new \Calificaciones\model\CalificacionesgeneralesModel();
        $CalificacionesusersModel = new \Calificaciones\model\CalificacionesusersModel();
        
        $CalificacionesEntity = new \Calificaciones\entity\CalificacionesEntity($eventos_pendientes['calificaciones']);
        $CalificacionesusersEntity = new Calificaciones\entity\CalificacionesusersEntity();
        $CalificacionesgeneralesEntity = new Calificaciones\entity\CalificacionesgeneralesEntity();
        
        $CalificacionesEntity->createdAt(date('Y-m-d H:i:s'));
        $CalificacionesEntity->status(1);
        $CalificacionesEntity->status_admin(1);
        $CalificacionesEntity->aprovado((getCoreConfig($seccion_config.'/calificaciones/moderado') == 1 ? 0 : 1));
        
        $CalificacionesgeneralesEntity->tabla($CalificacionesEntity->tabla());
        $CalificacionesgeneralesEntity->id_item($CalificacionesEntity->id_item());
       

        $result = $CalificacionesModel->save($CalificacionesEntity->getArrayCopy());
        if($result == REGISTRO_SUCCESS)
        {
            $id = $CalificacionesModel->getUltimoId();

            $CalificacionesEntity->exchangeArray([]);
            $CalificacionesEntity->status(1);
            $CalificacionesEntity->status_admin(1);
            $CalificacionesEntity->aprovado(1);
            $CalificacionesModel->setTampag(1000000000000000);
            $total = 0;
            if($CalificacionesModel->getData($CalificacionesEntity->getArrayCopy()) == REGISTRO_SUCCESS)
            {
                while($registro = $CalificacionesModel->getRows())
                {
                    $total += $registro['calificacion'];
                }
                $total = $total/$CalificacionesModel->getTotal();
            }

          
            
            $CalificacionesgeneralesEntity->tabla($CalificacionesEntity->tabla());
            $CalificacionesgeneralesEntity->id_item($CalificacionesEntity->id_item());
            $resultgeneral = $CalificacionesgeneralesModel->getData($CalificacionesgeneralesEntity->getArrayCopy());

            $CalificacionesgeneralesEntity->calificacion(round($total));

            
            if($resultgeneral == REGISTRO_SUCCESS)
            {
                $CalificacionesgeneralesModel->update($CalificacionesgeneralesEntity->getArrayCopy());      
            }
            else{
                $CalificacionesgeneralesModel->save($CalificacionesgeneralesEntity->getArrayCopy());      
            }
            $CalificacionesusersEntity->id_calificacion($id);
            $CalificacionesusersEntity->id_user($MySession->GetVar('id'));
            $CalificacionesusersModel->save($CalificacionesusersEntity->getArrayCopy());      
            if(getCoreConfig($seccion_config.'/calificaciones/moderado') == 1):
                $MyFlashMessage->setMsg("success",$MyMessageAlert->Message("calificacion_calificacion_moderada_guardada"));
            else:
                $MyFlashMessage->setMsg("success",$MyMessageAlert->Message("calificacion_calificacion_guardada"));
            endif;
        }
        else
        {
            $MyFlashMessage->setMsg("error",$MyMessageAlert->Message("guardar_generico_error"));
        }

    }

    $MySession->UnsetVar('calificaciones_eventos_pendientes');

}


function calificaciones_getStarsHTML($cal)
{
	if ($cal >= 5.0)
	{
		$cal= 5.0;
	}
	if ($cal <= 0)
	{
		$cal= 0;
	}

        $alt = $cal;
        $html = "<div class=\"rating\">";
	for($x=1; $x <= 5; $x++)
	{
		if($cal <= 0)
		{
			$html .= "<i class='icon icon-estrella-vacia _alpha'></i>";
		}
		elseif($cal > 0 && $cal < .4)
		{
			$html .= "<i class='icon icon-estrella-vacia _alpha'></i>";
			$cal = 0;
		}
                elseif($cal == .5)
		{
			$html .= "<i class='icon icon-estrella-llena'></i>";
			$cal = 0;
		}
                elseif($cal >.5 && $cal < 1)
		{
			$html .= "<i class='icon icon-estrella-llena'></i>";
			$cal = 0;
		}
                elseif($cal >= 1)
		{
			$html .= "<i class='icon icon-estrella-llena'></i>";
			$cal--;
		}
	}

	return $html.'</div>';
}


?>
