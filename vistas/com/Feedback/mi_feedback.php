<html lang="es">

<head>
    <link href="vistas/com/Feedback/feedback.css" rel="stylesheet" />
    <script>
        altura();
    </script>
    <style>
        .mf-lista {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 12px;
        }

        .mf-tarjeta {
            border: 2px solid var(--mx-borde);
            border-radius: 12px;
            padding: 14px;
            background: #fff;
            cursor: pointer;
            text-align: left;
            width: 100%;
            transition: border-color .15s, background-color .15s;
        }

        .mf-tarjeta:hover {
            border-color: #9cc9ec;
        }

        .mf-tarjeta.seleccionado {
            border-color: var(--mx-primario);
            background: var(--mx-primario-suave);
        }

        .mf-tarjeta .mf-periodo {
            font-size: 17px;
            font-weight: 700;
            color: var(--mx-texto);
        }

        .mf-nuevo {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--mx-primario);
            font-weight: 600;
            font-size: 12px;
            margin-top: 8px;
        }

    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Feedback &rsaquo; <b>Mi feedback</b></div>
        <h1 class="mx-titulo">Mi Feedback</h1>
        <p class="mx-subtitulo">Revisa el feedback que te compartió tu líder en cada período y confirma que lo leíste.</p>

        <div class="mx-tarjeta">
            <div class="mx-tarjeta-titulo"><i class="fa fa-comments-o"></i> Feedback por período</div>
            <div class="mf-lista mx-mt" id="listaFeedback"></div>
        </div>

        <div class="mx-tarjeta" id="detalleFeedback" style="display: none;"></div>
    </div>

    <script src="vistas/com/Feedback/feedback_comun.js"></script>
    <script src="vistas/com/Feedback/mi_feedback.js"></script>
</body>

</html>
