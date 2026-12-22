# Run:  python serve.py     then open the address it prints.
import http.server, socket, functools, os
here=os.path.dirname(os.path.abspath(__file__))
s=socket.socket(socket.AF_INET,socket.SOCK_DGRAM)
try: s.connect(('10.255.255.255',1)); ip=s.getsockname()[0]
except OSError: ip=None
finally: s.close()
print('This computer:          http://localhost:8000')
if ip: print('Phone on the same Wi-Fi: http://%s:8000'%ip)
print('Press Ctrl+C to stop.')
http.server.ThreadingHTTPServer(('0.0.0.0',8000),functools.partial(http.server.SimpleHTTPRequestHandler,directory=here)).serve_forever()
