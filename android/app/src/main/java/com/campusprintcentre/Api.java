package com.campusprintcentre;

import android.content.Context;
import android.content.SharedPreferences;
import org.json.*;
import java.io.*;
import java.net.*;

public class Api {
    // Android emulator: 10.0.2.2 points to the host PC's localhost.
    public static final String BASE_URL = "http://10.0.2.2/CampusPrintCentre/backend/api/index.php";
    private static final String PREF = "campus_print_session";
    public static void saveSession(Context c, String token, String role, String name) {
        c.getSharedPreferences(PREF,0).edit().putString("token",token).putString("role",role).putString("name",name).apply();
    }
    public static String token(Context c) { return c.getSharedPreferences(PREF,0).getString("token",""); }
    public static String role(Context c) { return c.getSharedPreferences(PREF,0).getString("role",""); }
    public static String name(Context c) { return c.getSharedPreferences(PREF,0).getString("name",""); }
    public static void clear(Context c) { c.getSharedPreferences(PREF,0).edit().clear().apply(); }
    public static JSONObject request(String action, String method, JSONObject data, String bearer) throws Exception {
        URL url = new URL(BASE_URL + "?action=" + URLEncoder.encode(action,"UTF-8"));
        HttpURLConnection c=(HttpURLConnection)url.openConnection(); c.setRequestMethod(method); c.setConnectTimeout(15000); c.setReadTimeout(20000); c.setRequestProperty("Accept","application/json");
        if(bearer!=null && !bearer.isEmpty()) c.setRequestProperty("Authorization","Bearer "+bearer);
        if(data!=null){ c.setDoOutput(true); c.setRequestProperty("Content-Type","application/json; charset=UTF-8"); try(OutputStream os=c.getOutputStream()){os.write(data.toString().getBytes("UTF-8"));} }
        int code=c.getResponseCode(); InputStream is=(code>=200 && code<400)?c.getInputStream():c.getErrorStream(); String text=read(is); c.disconnect(); JSONObject result=new JSONObject(text); if(code>=400) throw new IOException(result.optString("message","Request failed ("+code+")")); return result;
    }
    public static JSONObject upload(Context ctx, String uriString, String title, String pages, String copies, String mode) throws Exception {
        String boundary="----CampusPrint"+System.currentTimeMillis(); URL url=new URL(BASE_URL+"?action=submit"); HttpURLConnection c=(HttpURLConnection)url.openConnection(); c.setRequestMethod("POST"); c.setDoOutput(true); c.setConnectTimeout(20000); c.setReadTimeout(30000); c.setRequestProperty("Authorization","Bearer "+token(ctx)); c.setRequestProperty("Content-Type","multipart/form-data; boundary="+boundary);
        try(DataOutputStream out=new DataOutputStream(c.getOutputStream())) {
            field(out,boundary,"document_title",title); field(out,boundary,"page_count",pages); field(out,boundary,"copies",copies); field(out,boundary,"print_mode",mode);
            UriParts.writePdf(ctx, uriString, out, boundary);
            out.writeBytes("--"+boundary+"--\r\n");
        }
        int code=c.getResponseCode(); String response=read(code<400?c.getInputStream():c.getErrorStream()); c.disconnect(); JSONObject json=new JSONObject(response); if(code>=400) throw new IOException(json.optString("message","Upload failed")); return json;
    }

    public static java.io.File downloadPdf(Context ctx, int requestId) throws Exception {
        URL url=new URL(BASE_URL+"?action=file&request_id="+requestId);
        HttpURLConnection c=(HttpURLConnection)url.openConnection(); c.setConnectTimeout(15000); c.setReadTimeout(30000); c.setRequestProperty("Authorization","Bearer "+token(ctx));
        int code=c.getResponseCode(); if(code>=400) throw new IOException("PDF request failed ("+code+")");
        java.io.File dir=new java.io.File(ctx.getCacheDir(),"pdfs"); if(!dir.exists())dir.mkdirs(); java.io.File file=new java.io.File(dir,"print-job-"+requestId+".pdf");
        try(InputStream in=c.getInputStream();FileOutputStream out=new FileOutputStream(file)){byte[] buf=new byte[8192];int n;while((n=in.read(buf))!=-1)out.write(buf,0,n);} c.disconnect(); return file;
    }
    private static void field(DataOutputStream o,String b,String n,String v)throws Exception{o.writeBytes("--"+b+"\r\nContent-Disposition: form-data; name=\""+n+"\"\r\n\r\n"+v+"\r\n");}
    private static String read(InputStream in)throws Exception{ByteArrayOutputStream b=new ByteArrayOutputStream();byte[] x=new byte[8192];int n;while((n=in.read(x))!=-1)b.write(x,0,n);return b.toString("UTF-8");}
    static class UriParts {
      static void writePdf(Context ctx,String uriString,DataOutputStream out,String boundary)throws Exception {
        android.net.Uri uri=android.net.Uri.parse(uriString); String name="document.pdf";
        try(android.database.Cursor cur=ctx.getContentResolver().query(uri,null,null,null,null)){if(cur!=null&&cur.moveToFirst()){int i=cur.getColumnIndex(android.provider.OpenableColumns.DISPLAY_NAME);if(i>=0)name=cur.getString(i);}}
        if(!name.toLowerCase().endsWith(".pdf"))throw new IOException("Choose a PDF file");
        out.writeBytes("--"+boundary+"\r\nContent-Disposition: form-data; name=\"pdf\"; filename=\""+name.replace("\"","")+"\"\r\nContent-Type: application/pdf\r\n\r\n");
        try(InputStream in=ctx.getContentResolver().openInputStream(uri)){byte[] buf=new byte[8192];int n;while((n=in.read(buf))!=-1)out.write(buf,0,n);} out.writeBytes("\r\n");
      }
    }
}
