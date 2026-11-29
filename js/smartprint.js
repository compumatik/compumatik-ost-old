// JavaScript Document

<!-- SmartPrint() -->
<!-- Original:  Jean-Luc Boutin (jean-luc.boutin@dwwwd.com) -->
<!-- Web Site:  http://www.smartfactory.ca/ -->
<!-- Copyright � 2005 Jean-Luc Boutin  -->

function SmartPrint(e) {
	var pdata="";
	var nbStyle;
	var loop;
	var Obj;
	var media;
	var printstyle = false;
	var IE4plus = (document.all) ? true : false;
	var today;
	
	Obj = findObj(e);
	
	// Masquer les boutons Edit avant d'ouvrir la fenêtre d'impression
	var editButtons = Obj.querySelectorAll('.edit-button');
	var originalDisplay = [];
	editButtons.forEach(function(button, index) {
		originalDisplay[index] = button.style.display;
		button.style.display = 'none';
	});
	
	nbStyle = document.styleSheets.length;
	for (loop = 0;loop < nbStyle;loop++) {
		media = (IE4plus) ? document.styleSheets[loop].media : document.styleSheets[loop].media.mediaText;
		if (media.indexOf("print") != -1) printstyle = true;
	}
	pdata = '<html><head>';
	for (loop = 0;loop < nbStyle;loop++) {
		pdata += '<link rel="StyleSheet" href="'+document.styleSheets[loop].href+'" type="text/css" ';
		media = (IE4plus) ? document.styleSheets[loop].media : document.styleSheets[loop].media.mediaText;
		pdata += (printstyle == true) ? ' media="'+media+'" />' : ' media="all" />';
	}
	pdata += '<style>.edit-button { display: none !important; }</style>';
	pdata += '<'+'script language="JavaScript" type="text/JavaScript">function printPage() {	window.print();	window.close();}<'+'/script>';
	pdata += '</head><body onload="printPage()"><table width="775"><tr><td>';
	pdata += Obj.innerHTML;
	if (IE4plus) {
		today = new Date();
		datestamp = today.getFullYear() + '-';
		if (today.getMonth() < 9) datestamp += '0';
		datestamp +=  (today.getMonth() + 1) + '-';
		if (today.getDate() < 10) datestamp += '0';
		datestamp += today.getDate() + ' ';
		if (today.getHours() < 10) datestamp += '0';
		datestamp += today.getHours() + ':';
		if (today.getMinutes() < 10) datestamp += '0';
		datestamp += today.getMinutes();
		pdata += '</td></tr></table><br /><div align="right">['+datestamp+']</div>';
	}
	pdata += '</body></html>';
	print_window = window.open("about:blank","","width=800, height=1500, scrollbars=yes");
	print_window.document.open();
	print_window.document.write(pdata);
	print_window.document.close();
	
	// Restaurer l'affichage des boutons après un délai
	setTimeout(function() {
		editButtons.forEach(function(button, index) {
			button.style.display = originalDisplay[index];
		});
	}, 1000);
}

function showDoc(e) {
	var Obj;
	
	Obj = findObj(e);
	Obj.style.backgroundColor='lightblue';	
}

function hideDoc(e) {
	var Obj;
	
	Obj = findObj(e);
	Obj.style.backgroundColor='transparent';	

}

function findObj(theObj, theDoc)
{
  var p, i, foundObj;
  
  if(!theDoc) theDoc = document;
  if( (p = theObj.indexOf("?")) > 0 && parent.frames.length)
  {
    theDoc = parent.frames[theObj.substring(p+1)].document;
    theObj = theObj.substring(0,p);
  }
  if(!(foundObj = theDoc[theObj]) && theDoc.all) foundObj = theDoc.all[theObj];
  for (i=0; !foundObj && i < theDoc.forms.length; i++) 
    foundObj = theDoc.forms[i][theObj];
  for(i=0; !foundObj && theDoc.layers && i < theDoc.layers.length; i++) 
    foundObj = findObj(theObj,theDoc.layers[i].document);
  if(!foundObj && document.getElementById) foundObj = document.getElementById(theObj);
  
  return foundObj;
}