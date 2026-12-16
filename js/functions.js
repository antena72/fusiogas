function mostrarPassword() {
    var x = document.getElementById("loginPassword");
    if (x.type === "password") {
      x.type = "text";
    } else {
      x.type = "password";
    }
  }

function toTitleCase(str) {
    return str.replace(/(?:^|\s)\w/g, function(match) {
        return match.toUpperCase();
    });
}

//muestra spinner mientras
function esperar(div){
    $("#"+div).html('<div class="col-12 text-center"><i class="fas fa-sync fa-spin fa-2x"></i> </div>');
}

function datosTaller(div) {
    let html = "";

    //busca en la base
    //buscar datos del promotor
    $.ajax({
        type: "GET", //we are using GET method to get all record from the server
        url: '/fusiogas/admin/herramientas/herramientas_query_talleres.php',

        success: function(response) { 

            response = JSON.parse(response);
            console.log(response);
            $.each(response, function(key, value) {
                
                html += "<option value='" + value.taller_id + "'>" + value.taller_nombre + '</option> ';
            })
    
        $("."+div).append(html);
        },
        error: function (xhr, ajaxOptions, thrownError) {
            alert(xhr.status);
            alert(thrownError);
          }
    });
}
function datosPromotor(valuePromotor, div) {
    let html = "";
    $("#"+div).html(' ');

    //busca en la base
    //buscar datos del promotor
    $.ajax({
        type: "GET", //we are using GET method to get all record from the server
        url: '/fusiogas/admin/herramientas/herramientas_query_promotor.php',
        data: {
            'id': valuePromotor
        }, // get the route value
        success: function(response) { 

            response = JSON.parse(response);
            console.log(response);
            $.each(response, function(key, value) {
                
                html += "<p><small><strong>" + value.usuario + '</strong> ' + toTitleCase(value.nombre);
            })
    
        $("#"+div).append(html);
        }
    });
}

function listaTalleres(tipo,campo,listaTalleres,div){
    lista = '';
    if(tipo == 'checklist'){
        for (i=0; i<listaTalleres.length; i++) {
            lista += '<div class="form-check form-check">';
            lista += '<input class="form-check-input" type="checkbox" name="'+campo+'" value="' + listaTalleres[i] + '">';
            lista += '<label class="form-check-label">' + listaTalleres[i] + '</label>';
            lista += '</div>';
        }                        
    }
    $(div).html(lista);
}

function camelCase(str) {
    // Using replace method with regEx
    return str.replace(/(?:^\w|[A-Z]|\b\w)/g, function (word, index) {
        return index == 0 ? word.toLowerCase() : word.toUpperCase();
    }).replace(/\s+/g, '');
}