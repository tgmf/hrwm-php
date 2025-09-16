//alert ('Привет я Progress.js');
var num = document.getElementsByClassName('Progress');
	// для каждого элемента массива пока есть массив=
for(var i = 0; i < num.length; i++)
{ 
	// повесим на элемент массива функцию
	num[i].onclick = f3;	  
}
function f3()
{
 
var id = this.id; 
  
	// выведем переменную 
                // alert(id);
      
				// POST пример 
			var params = 'testProgress=' + id; // передаваемая на сервер строка
			       // alert (params);
			ajaxPOST(params);  
			function ajaxPOST(params)
			{
				var request = new XMLHttpRequest();
					request.onreadystatechange = function()
					{
					if(request.readyState == 4 && request.status == 200 )
						{  
							var z = request.responseText;  
						}
					}  							
				request.open('POST', 'https://helpseller.ru/__HR/processing/tests/testsProc.php');
				request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');   
				request.send(params); 

				  
} 
}

